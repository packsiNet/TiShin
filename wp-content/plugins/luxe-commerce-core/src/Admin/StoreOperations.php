<?php
namespace LuxeCommerce\Admin;

use LuxeCommerce\Account\Customer;
use LuxeCommerce\Commerce\Money;
use LuxeCommerce\Commerce\Shipments;
use LuxeCommerce\Infrastructure\StoreLock;

defined( 'ABSPATH' ) || exit;

final class StoreOperations {
	private const PAGE_SIZE = 20;

	public static function screen( string $view, int $id, bool $submit ): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			StorePortal::notice( 'ووکامرس باید فعال باشد.', true );
			return;
		}

		if ( '1' === StorePortal::input( 'saved', $_GET ) ) {
			StorePortal::notice( 'تغییرات ذخیره شد.' );
		}
		try {
			match ( $view ) {
				'products' => self::products( $id, $submit ),
				'categories' => self::categories( $id, $submit ),
				'product-options' => self::product_options( $submit ),
				'orders' => self::orders( $id, $submit ),
				'coupons' => self::coupons( $id, $submit ),
				'customers' => self::customers( $id ),
				'support' => self::support( $id, $submit ),
				'reviews' => self::reviews( $id, $submit ),
				'settings' => self::settings( $submit ),
				default => self::dashboard(),
			};
		} catch ( \WC_Data_Exception | \InvalidArgumentException $error ) {
			status_header( 422 );
			StorePortal::notice( $error->getMessage(), true );
			printf( '<a href="%s">بازگشت به فرم</a>', esc_url( StorePortal::url( $view, $id ? array( 'id' => $id ) : array( 'new' => 1 ) ) ) );
		}
	}

	private static function post( string $key ): string {
		return StorePortal::input( $key, $_POST );
	}

	private static function value( string $key ): string {
		return sanitize_text_field( self::post( $key ) );
	}

	private static function page_number(): int {
		return max( 1, absint( StorePortal::input( 'pg', $_GET ) ) );
	}

	private static function done( string $view, int $id = 0 ): never {
		$args = array_filter( array( 'id' => $id, 'saved' => 1 ) );
		StorePortal::redirect( StorePortal::url( $view, $args ) );
	}

	private static function invalid( string $message ): never {
		throw new \InvalidArgumentException( $message );
	}

	private static function missing(): void {
		status_header( 404 );
		StorePortal::notice( 'مورد موردنظر پیدا نشد.', true );
	}

	private static function field( string $label, string $name, $value = '', string $type = 'text', string $attributes = '' ): void {
		printf( '<label>%s<input name="%s" value="%s" type="%s" %s></label>', esc_html( $label ), esc_attr( $name ), esc_attr( (string) $value ), esc_attr( $type ), $attributes ); // Attributes are static strings from callers.
	}

	private static function select( string $label, string $name, array $choices, $value ): void {
		printf( '<label>%s<select name="%s">', esc_html( $label ), esc_attr( $name ) );
		foreach ( $choices as $key => $text ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( (string) $key ), selected( $value, $key, false ), esc_html( $text ) );
		}
		echo '</select></label>';
	}

	private static function checkbox( string $label, string $name, bool $value ): void {
		printf( '<label class="store-check"><input name="%s" type="checkbox" value="1"%s>%s</label>', esc_attr( $name ), checked( $value, true, false ), esc_html( $label ) );
	}

	private static function textarea( string $label, string $name, string $value ): void {
		printf( '<label>%s<textarea name="%s" rows="5">%s</textarea></label>', esc_html( $label ), esc_attr( $name ), esc_textarea( $value ) );
	}

	private static function submit( string $label = 'ذخیره' ): void {
		printf( '<div class="store-tools"><button type="submit">%s</button></div></form>', esc_html( $label ) );
	}

	private static function add_link( string $view, string $title ): void {
		printf( '<a class="store-button" href="%s">%s</a>', esc_url( StorePortal::url( $view, array( 'new' => 1 ) ) ), esc_html( $title ) );
	}

	private static function rows( array $rows ): void {
		if ( ! $rows ) {
			echo '<p>موردی پیدا نشد.</p>';
			return;
		}
		echo '<ul class="store-list">';
		foreach ( $rows as list( $label, $url, $detail ) ) {
			printf( '<li><a href="%s">%s</a><span>%s</span></li>', esc_url( $url ), esc_html( $label ), esc_html( $detail ) );
		}
		echo '</ul>';
	}

	private static function dashboard(): void {
		$inventory = wp_count_posts( 'product' );
		$numbers = array(
			array( 'محصولات منتشرشده', (int) $inventory->publish, 'products' ),
			array( 'سفارش‌های در حال انجام', wc_orders_count( 'processing' ), 'orders' ),
			array( 'سفارش‌های در انتظار پرداخت', wc_orders_count( 'pending' ), 'orders' ),
		);
		echo '<div class="store-metrics">';
		foreach ( $numbers as list( $name, $count, $view ) ) {
			printf( '<a class="store-card store-metric" href="%s"><strong>%s</strong><span>%s</span></a>', esc_url( StorePortal::url( $view ) ), esc_html( number_format_i18n( $count ) ), esc_html( $name ) );
		}
		echo '</div><div class="store-tools">';
		self::add_link( 'products', 'افزودن محصول' );
		self::add_link( 'sections', 'انتشار در قالب رخسار' );
		echo '</div><h2>آخرین سفارش‌ها</h2>';
		self::order_rows( wc_get_orders( array( 'type' => 'shop_order', 'limit' => 6 ) ) );
		$report = Operations::report( current_datetime()->setTime( 0, 0 ) );
		echo '<h2>فروش این ماه</h2>';
		if ( ! $report['totals'] ) {
			echo '<p>سفارش پرداخت‌شده‌ای ثبت نشده است.</p>';
		}
		foreach ( $report['totals'] as $currency => $totals ) {
			$decimals = in_array( $currency, array( 'IRT', 'IRR' ), true ) ? 0 : max( 2, wc_get_price_decimals() );
			printf( '<p>%s · %s سفارش پرداخت‌شده</p>', wp_kses_post( wc_price( $totals['month'] / 10 ** $decimals, array( 'currency' => $currency, 'decimals' => $decimals ) ) ), esc_html( number_format_i18n( $totals['count'] ) ) );
		}
	}

	private static function products( int $id, bool $submit ): void {
		$product = $id ? wc_get_product( $id ) : new \WC_Product_Simple();
		if ( ! $product || $product->is_type( 'variation' ) || 'trash' === $product->get_status() ) {
			self::missing();
			return;
		}
		$action = self::value( 'action' );
		if ( $submit ) {
			if ( str_starts_with( $action, 'variation-' ) && $product instanceof \WC_Product_Variable ) {
				self::save_variation( $product, $action );
			}
			self::save_product( $product );
		}

		if ( $id || isset( $_GET['new'] ) ) {
			echo '<h2>' . ( $id ? 'ویرایش محصول' : 'محصول تازه' ) . '</h2>';
			StorePortal::form( 'products', $id );
			self::field( 'نام محصول', 'name', $product->get_name(), 'text', 'required maxlength="200"' );
			if ( ! $id ) {
				self::select( 'نوع محصول', 'product_type', array( 'simple' => 'ساده', 'variable' => 'متغیر' ), 'simple' );
			}
			self::textarea( 'توضیح محصول', 'description', $product->get_description() );
			self::textarea( 'توضیح کوتاه', 'short_description', $product->get_short_description() );
			self::select( 'وضعیت', 'status', array( 'draft' => 'پیش‌نویس', 'publish' => 'منتشرشده', 'pending' => 'در انتظار بررسی', 'private' => 'خصوصی' ), $product->get_status() );
			self::product_prices( $product, ! $product->is_type( 'variable' ) && ! $product->is_type( 'grouped' ) );
			self::checkbox( 'محصول مجازی', 'virtual', $product->get_virtual() );
			self::product_categories( $product );
			if ( $product->get_image_id() ) {
				echo wp_get_attachment_image( $product->get_image_id(), 'thumbnail', false, array( 'class' => 'store-thumb' ) );
				self::checkbox( 'برداشتن تصویر محصول', 'remove_image', false );
			}
			self::field( 'تصویر محصول', 'image', '', 'file', 'accept="image/jpeg,image/png,image/webp,image/avif"' );
			if ( $product->is_type( array( 'simple', 'variable' ) ) ) {
				self::variation_attributes( $product );
			}
			self::submit( 'ذخیرهٔ محصول' );

			if ( $product instanceof \WC_Product_Variable && $id ) {
				self::variations( $product );
			}
		}

		$query = sanitize_text_field( StorePortal::input( 'q', $_GET ) );
		$page = self::page_number();
		echo '<div class="store-tools">';
		self::add_link( 'products', 'افزودن محصول' );
		printf( '<form action="%s"><label>جستجوی نام یا شناسهٔ محصول<input name="q" value="%s"></label><button type="submit">جستجو</button></form>', esc_url( StorePortal::url( 'products' ) ), esc_attr( $query ) );
		echo '</div>';
		$args = array(
			'post_type' => 'product', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => self::PAGE_SIZE, 'paged' => $page,
		);
		if ( ctype_digit( $query ) ) {
			$args['p'] = (int) $query;
		} else {
			$args['s'] = $query;
		}
		$result = new \WP_Query( $args );
		$rows = array();
		foreach ( $result->posts as $item ) {
			$entry = wc_get_product( $item->ID );
			if ( $entry ) {
				$rows[] = array(
					$entry->get_name(), StorePortal::url( 'products', array( 'id' => $entry->get_id() ) ),
					( get_post_status_object( $entry->get_status() )->label ?? '' ) . ' · ' . ( $entry->get_manage_stock() ? 'موجودی ' . $entry->get_stock_quantity() : ( $entry->is_in_stock() ? 'موجود' : 'ناموجود' ) ),
				);
			}
		}
		self::rows( $rows );
		StorePortal::pages( 'products', $page, $result->max_num_pages, array( 'q' => $query ) );
	}

	private static function product_prices( \WC_Product $product, bool $has_price ): void {
		echo '<div class="store-fields">';
		self::field( 'شناسهٔ انبار (SKU)', 'sku', $product->get_sku() );
		if ( $has_price ) {
			self::field( 'قیمت عادی', 'regular_price', $product->get_regular_price(), 'text', 'inputmode="decimal"' );
			self::field( 'قیمت تخفیف', 'sale_price', $product->get_sale_price(), 'text', 'inputmode="decimal"' );
		}
		self::field( 'تعداد موجودی', 'stock', $product->get_manage_stock( 'edit' ) ? $product->get_stock_quantity( 'edit' ) : '', 'text', 'inputmode="numeric"' );
		self::select( 'وضعیت موجودی', 'stock_status', array( 'instock' => 'موجود', 'outofstock' => 'ناموجود', 'onbackorder' => 'پیش‌سفارش' ), $product->get_stock_status( 'edit' ) );
		echo '</div>';
	}

	private static function set_product_prices( \WC_Product $product, bool $has_price ): void {
		$product->set_sku( self::value( 'sku' ) );
		if ( $has_price ) {
			$product->set_props( self::price_values() );
		}
		$stock = Money::ascii_digits( self::value( 'stock' ) );
		if ( '' !== $stock && ! ctype_digit( $stock ) ) {
			self::invalid( 'موجودی را به صورت یک عدد صحیح وارد کنید.' );
		}
		$product->set_manage_stock( '' !== $stock );
		if ( '' !== $stock ) {
			$product->set_stock_quantity( (int) $stock );
		}
		$status = self::value( 'stock_status' );
		if ( ! in_array( $status, array( 'instock', 'outofstock', 'onbackorder' ), true ) ) {
			self::invalid( 'وضعیت موجودی معتبر نیست.' );
		}
		$product->set_stock_status( $status );
	}

	private static function price_values(): array {
		$regular = self::decimal( 'regular_price' );
		$sale = self::decimal( 'sale_price' );
		if ( '' !== $sale && ( '' === $regular || (float) $sale >= (float) $regular ) ) {
			self::invalid( 'قیمت تخفیف باید از قیمت عادی کمتر باشد.' );
		}
		return array( 'regular_price' => $regular, 'sale_price' => $sale );
	}

	private static function decimal( string $key ): string {
		$value = str_replace( '٫', '.', Money::ascii_digits( self::value( $key ) ) );
		if ( '' !== $value && ! preg_match( '/^\d{1,12}(?:\.\d{1,8})?$/D', $value ) ) {
			self::invalid( 'مقدار عددی معتبر وارد کنید.' );
		}
		return $value;
	}

	private static function product_categories( \WC_Product $product ): void {
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
		echo '<fieldset><legend>دسته‌بندی محصول</legend><div class="store-choices">';
		if ( ! is_wp_error( $terms ) ) {
			$selected = $product->get_category_ids();
			foreach ( $terms as $term ) {
				printf( '<label class="store-check"><input type="checkbox" name="categories[]" value="%d"%s>%s</label>', $term->term_id, checked( in_array( $term->term_id, $selected, true ), true, false ), esc_html( $term->name ) );
			}
		}
		echo '</div></fieldset>';
	}

	private static function save_product( \WC_Product $product ): never {
		$name = self::value( 'name' );
		$status = self::value( 'status' );
		if ( '' === $name || ! in_array( $status, array( 'draft', 'publish', 'pending', 'private' ), true ) ) {
			self::invalid( 'نام و وضعیت معتبر برای محصول وارد کنید.' );
		}
		$id = $product->get_id();
		$has_size_or_color = self::selected_terms( 'pa_size' ) || self::selected_terms( 'pa_color' );
		$convert = $product->is_type( 'simple' ) && ( $has_size_or_color || ( ! $id && 'variable' === self::value( 'product_type' ) ) );
		if ( $convert ) {
			$product = new \WC_Product_Variable( $id );
		}
		$product->set_name( $name );
		$product->set_status( $status );
		$product->set_description( wp_kses_post( self::post( 'description' ) ) );
		$product->set_short_description( wp_kses_post( self::post( 'short_description' ) ) );
		$product->set_virtual( ! empty( $_POST['virtual'] ) );
		self::set_product_prices( $product, ! $product->is_type( 'variable' ) && ! $product->is_type( 'grouped' ) );
		$categories = array_filter( array_map( 'absint', (array) ( $_POST['categories'] ?? array() ) ), static fn ( int $id ): bool => (bool) term_exists( $id, 'product_cat' ) );
		$product->set_category_ids( $categories );
		if ( $product->is_type( 'variable' ) ) {
			self::set_variation_attributes( $product );
		}

		$variation_prices = array();
		if ( $convert && $product->get_attributes() ) {
			$prices = self::price_values();
			if ( '' !== $prices['regular_price'] ) {
				$variation_prices = $prices;
			} elseif ( $id ) {
				self::invalid( 'برای تبدیل محصول ساده به محصول متغیر، قیمت عادی را وارد کنید.' );
			}
		}

		$image = StorePortal::image_upload( 'image', $product->get_id() );
		if ( is_wp_error( $image ) ) {
			self::invalid( $image->get_error_message() );
		}
		if ( $image || ! empty( $_POST['remove_image'] ) ) {
			$product->set_image_id( $image );
		}
		if ( $variation_prices ) {
			$variation_defaults = $variation_prices + array(
				'virtual'      => $product->get_virtual(),
				'stock_status' => $product->get_stock_status( 'edit' ),
			);
			// Publish the variable product after its first variations are saved.
			$product->set_status( 'draft' );
			$product->save();
			$product->get_data_store()->create_all_product_variations( $product, -1, $variation_defaults );
			$product = \WC_Product_Variable::sync( $product->get_id() );
			$product->set_status( $status );
		}
		self::done( 'products', $product->save() );
	}

	private static function variation_attributes( \WC_Product $product ): void {
		$used = (bool) $product->get_children();
		echo '<fieldset><legend>سایز، رنگ و سایر ویژگی‌ها</legend>';
		printf( '<p><a href="%s">تعریف سایز یا رنگ تازه</a></p>', esc_url( StorePortal::url( 'product-options' ) ) );
		if ( $product->is_type( 'simple' ) ) {
			echo '<p>با انتخاب سایز یا رنگ، محصول متغیر می‌شود. اگر قیمت عادی را وارد کنید، ترکیب‌های انتخاب‌شده با همین قیمت ساخته می‌شوند.</p>';
		}
		if ( $used ) {
			echo '<p>پس از ذخیرهٔ گزینه‌های تازه، از بخش «تنوع‌های محصول» برای ثبت قیمت و موجودی هر ترکیب استفاده کنید.</p>';
		}
		$attributes = $product->get_attributes();
		foreach ( wc_get_attribute_taxonomies() as $taxonomy ) {
			$name = wc_attribute_taxonomy_name( $taxonomy->attribute_name );
			$choices = get_terms( array( 'taxonomy' => $name, 'hide_empty' => false ) );
			if ( is_wp_error( $choices ) || ! $choices ) {
				continue;
			}
			printf( '<h3>%s</h3><div class="store-choices">', esc_html( $taxonomy->attribute_label ) );
			$selected = isset( $attributes[ $name ] ) && $attributes[ $name ]->get_variation() ? $attributes[ $name ]->get_options() : array();
			foreach ( $choices as $term ) {
				$checked = in_array( $term->term_id, $selected, true );
				printf( '<label class="store-check"><input type="checkbox" name="attributes[%s][]" value="%d"%s%s>%s</label>', esc_attr( $name ), $term->term_id, checked( $checked, true, false ), disabled( $used && $checked, true, false ), esc_html( $term->name ) );
			}
			echo '</div>';
		}
		echo '</fieldset>';
	}

	private static function selected_terms( string $taxonomy ): array {
		$attributes = (array) ( $_POST['attributes'] ?? array() );
		$ids = array();
		foreach ( (array) ( $attributes[ $taxonomy ] ?? array() ) as $value ) {
			$id = is_string( $value ) ? absint( $value ) : 0;
			if ( $id && term_exists( $id, $taxonomy ) ) {
				$ids[] = $id;
			}
		}
		return array_unique( $ids );
	}

	private static function set_variation_attributes( \WC_Product $product ): void {
		$used = (bool) $product->get_children();
		$attributes = $product->get_attributes();
		foreach ( wc_get_attribute_taxonomies() as $taxonomy ) {
			$name = wc_attribute_taxonomy_name( $taxonomy->attribute_name );
			$term_ids = self::selected_terms( $name );
			if ( $used && isset( $attributes[ $name ] ) && $attributes[ $name ]->get_variation() ) {
				$term_ids = array_merge( $term_ids, $attributes[ $name ]->get_options() );
			}
			if ( ! $term_ids ) {
				if ( isset( $attributes[ $name ] ) && $attributes[ $name ]->get_variation() ) {
					unset( $attributes[ $name ] );
				}
				continue;
			}
			$attribute = new \WC_Product_Attribute();
			$attribute->set_id( (int) $taxonomy->attribute_id );
			$attribute->set_name( $name );
			$attribute->set_options( array_unique( $term_ids ) );
			$attribute->set_visible( true );
			$attribute->set_variation( true );
			$attributes[ $name ] = $attribute;
		}
		$product->set_attributes( array_values( $attributes ) );
	}

	private static function variations( \WC_Product_Variable $product ): void {
		$attributes = self::variation_choices( $product );
		if ( ! $attributes ) {
			return;
		}
		echo '<h2>تنوع‌های محصول</h2>';
		$children = $product->get_children();
		$page = max( 1, absint( StorePortal::input( 'pg', $_GET ) ) );
		$entries = array_map( 'wc_get_product', array_slice( $children, ( $page - 1 ) * self::PAGE_SIZE, self::PAGE_SIZE ) );
		array_unshift( $entries, new \WC_Product_Variation() );
		foreach ( $entries as $entry ) {
			if ( ! $entry instanceof \WC_Product_Variation ) {
				continue;
			}
			StorePortal::form( 'products', $product->get_id() );
			printf( '<h3>%s</h3><input type="hidden" name="action" value="variation-%d">', $entry->get_id() ? 'تنوع #' . esc_html( (string) $entry->get_id() ) : 'تنوع تازه', $entry->get_id() );
			foreach ( $attributes as $name => $choices ) {
				$key = sanitize_title( $name );
				self::select( wc_attribute_label( $name ), 'variation[' . $key . ']', array( '' => 'همه' ) + $choices, $entry->get_attributes()[ $key ] ?? '' );
			}
			self::product_prices( $entry, true );
			self::select( 'وضعیت تنوع', 'variation_status', array( 'publish' => 'فعال', 'private' => 'غیرفعال' ), $entry->get_status() ?: 'publish' );
			self::submit( 'ذخیرهٔ تنوع' );
		}
		StorePortal::pages( 'products', $page, (int) ceil( count( $children ) / self::PAGE_SIZE ), array( 'id' => $product->get_id() ) );
	}

	private static function variation_choices( \WC_Product_Variable $product ): array {
		$attributes = array();
		foreach ( $product->get_attributes() as $attribute ) {
			if ( ! $attribute->get_variation() ) {
				continue;
			}
			$name = $attribute->get_name();
			$values = $attribute->is_taxonomy()
				? wp_list_pluck( wc_get_product_terms( $product->get_id(), $name, array( 'fields' => 'all' ) ), 'name', 'slug' )
				: array_combine( $attribute->get_options(), $attribute->get_options() );
			$attributes[ $name ] = $values;
		}
		return $attributes;
	}

	private static function save_variation( \WC_Product_Variable $product, string $action ): never {
		$id = absint( substr( $action, strlen( 'variation-' ) ) );
		$variation = $id ? wc_get_product( $id ) : new \WC_Product_Variation();
		if ( ! $variation instanceof \WC_Product_Variation || ( $id && $variation->get_parent_id() !== $product->get_id() ) ) {
			self::invalid( 'تنوع متعلق به این محصول نیست.' );
		}
		$attributes = array();
		foreach ( self::variation_choices( $product ) as $name => $choices ) {
			$key = sanitize_title( $name );
			$value = StorePortal::input( $key, (array) ( $_POST['variation'] ?? array() ) );
			if ( '' !== $value && ! array_key_exists( $value, $choices ) ) {
				self::invalid( 'مقدار ویژگی معتبر نیست.' );
			}
			$attributes[ $key ] = $value;
		}
		$status = self::value( 'variation_status' );
		if ( ! $attributes || ! in_array( $status, array( 'publish', 'private' ), true ) ) {
			self::invalid( 'ویژگی و وضعیت تنوع را بررسی کنید.' );
		}
		$variation->set_parent_id( $product->get_id() );
		$variation->set_attributes( $attributes );
		$variation->set_status( $status );
		self::set_product_prices( $variation, true );
		$variation->save();
		\WC_Product_Variable::sync( $product );
		self::done( 'products', $product->get_id() );
	}

	private static function product_options( bool $submit ): void {
		$forms = array(
			'numeric' => array( 'size', 'سایز عددی', 'مثلاً 85 یا 90' ),
			'letter'  => array( 'size', 'سایز حروفی', 'مثلاً S، L، XL یا XXK' ),
			'color'   => array( 'color', 'رنگ محصول', 'مثلاً مشکی یا زرشکی' ),
		);
		if ( $submit ) {
			$kind = self::value( 'kind' );
			$name = self::value( 'name' );
			if ( ! isset( $forms[ $kind ] ) || '' === $name || mb_strlen( $name ) > 50 ) {
				self::invalid( 'نوع و نام گزینه را بررسی کنید.' );
			}
			if ( 'numeric' === $kind ) {
				$name = ltrim( Money::ascii_digits( $name ), '0' );
				if ( ! preg_match( '/^[0-9]{1,6}$/D', $name ) ) {
					self::invalid( 'سایز عددی را مانند ۸۵ یا ۹۰ وارد کنید.' );
				}
			} elseif ( 'letter' === $kind ) {
				$name = strtoupper( $name );
				if ( ! preg_match( '/^[A-Z]{1,8}$/D', $name ) ) {
					self::invalid( 'سایز حروفی را مانند S، L، XL یا XXK وارد کنید.' );
				}
			}

			$slug = $forms[ $kind ][0];
			$taxonomy = wc_attribute_taxonomy_name( $slug );
			if ( ! wc_attribute_taxonomy_id_by_name( $slug ) ) {
				$result = wc_create_attribute( array(
					'name' => 'size' === $slug ? 'سایز' : 'رنگ',
					'slug' => $slug,
					'type' => 'select',
				) );
				if ( is_wp_error( $result ) ) {
					self::invalid( $result->get_error_message() );
				}
			}
			if ( ! taxonomy_exists( $taxonomy ) ) {
				// WooCommerce registers the new attribute on subsequent requests.
				register_taxonomy( $taxonomy, 'product', array( 'public' => false ) );
			}
			if ( ! get_term_by( 'name', $name, $taxonomy ) ) {
				$result = wp_insert_term( $name, $taxonomy );
				if ( is_wp_error( $result ) && 'term_exists' !== $result->get_error_code() ) {
					self::invalid( $result->get_error_message() );
				}
			}
			self::done( 'product-options' );
		}

		echo '<p>گزینه‌های ثبت‌شده در فرم محصول قابل انتخاب هستند.</p>';
		foreach ( $forms as $kind => [ $slug, $label, $hint ] ) {
			printf( '<h2>%s</h2>', esc_html( $label ) );
			StorePortal::form( 'product-options' );
			printf( '<input type="hidden" name="kind" value="%s"><p>%s</p>', esc_attr( $kind ), esc_html( $hint ) );
			self::field( $label, 'name', '', 'text', 'numeric' === $kind ? 'required inputmode="numeric" maxlength="6"' : 'required maxlength="50"' );
			self::submit( 'افزودن' );

			$terms = get_terms( array( 'taxonomy' => wc_attribute_taxonomy_name( $slug ), 'hide_empty' => false ) );
			if ( is_wp_error( $terms ) ) {
				continue;
			}
			$labels = array();
			foreach ( $terms as $term ) {
				$is_numeric = ctype_digit( Money::ascii_digits( $term->name ) );
				if ( 'color' === $kind || $is_numeric === ( 'numeric' === $kind ) ) {
					$labels[] = $term->name;
				}
			}
			if ( $labels ) {
				printf( '<p>%s</p>', esc_html( implode( '، ', $labels ) ) );
			}
		}
	}

	private static function categories( int $id, bool $submit ): void {
		$term = $id ? get_term( $id ) : null;
		$taxonomies = array( 'product_cat' => 'دستهٔ محصول', 'product_tag' => 'برچسب محصول', 'category' => 'دستهٔ نوشته' );
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$taxonomies[ wc_attribute_taxonomy_name( $attribute->attribute_name ) ] = $attribute->attribute_label;
		}
		if ( $id && ( ! $term instanceof \WP_Term || ! isset( $taxonomies[ $term->taxonomy ] ) ) ) {
			self::missing();
			return;
		}
		if ( $submit ) {
			if ( 'attribute' === self::value( 'action' ) && ! $id ) {
				$result = wc_create_attribute( array( 'name' => self::value( 'label' ), 'slug' => sanitize_title( self::value( 'slug' ) ) ) );
				if ( is_wp_error( $result ) ) {
					self::invalid( $result->get_error_message() );
				}
				self::done( 'categories' );
			}
			$taxonomy = $term->taxonomy ?? self::value( 'taxonomy' );
			if ( ! isset( $taxonomies[ $taxonomy ] ) || '' === self::value( 'name' ) ) {
				self::invalid( 'نام و نوع دسته‌بندی را بررسی کنید.' );
			}
			$args = array( 'name' => self::value( 'name' ), 'description' => sanitize_textarea_field( self::post( 'description' ) ) );
			if ( is_taxonomy_hierarchical( $taxonomy ) ) {
				$args['parent'] = absint( self::value( 'parent' ) );
			}
			$result = $id ? wp_update_term( $id, $taxonomy, $args ) : wp_insert_term( $args['name'], $taxonomy, $args );
			if ( is_wp_error( $result ) ) {
				self::invalid( $result->get_error_message() );
			}
			self::done( 'categories', (int) $result['term_id'] );
		}

		$taxonomy = $term->taxonomy ?? 'product_cat';
		echo '<h2>' . ( $id ? 'ویرایش عنوان' : 'افزودن دسته، برچسب یا مقدار ویژگی' ) . '</h2>';
		StorePortal::form( 'categories', $id );
		self::field( 'نام', 'name', $term->name ?? '', 'text', 'required' );
		if ( ! $id ) {
			self::select( 'نوع', 'taxonomy', $taxonomies, $taxonomy );
		}
		self::field( 'شناسهٔ دستهٔ والد (اختیاری)', 'parent', $term->parent ?? '', 'number', 'min="0"' );
		self::textarea( 'توضیح', 'description', $term->description ?? '' );
		self::submit();
		echo '<h2>تعریف ویژگی تازهٔ محصول</h2>';
		StorePortal::form( 'categories' );
		echo '<input type="hidden" name="action" value="attribute">';
		self::field( 'نام نمایشی ویژگی', 'label', '', 'text', 'required' );
		self::field( 'نامک لاتین', 'slug', '', 'text', 'required pattern="[a-z0-9-]+" maxlength="28"' );
		self::submit( 'افزودن ویژگی' );

		foreach ( $taxonomies as $key => $label ) {
			printf( '<h2>%s</h2>', esc_html( $label ) );
			$terms = get_terms( array( 'taxonomy' => $key, 'hide_empty' => false ) );
			if ( ! is_wp_error( $terms ) ) {
				self::rows( array_map( static fn ( \WP_Term $row ): array => array(
					$row->name, StorePortal::url( 'categories', array( 'id' => $row->term_id ) ), '#' . $row->term_id,
				), $terms ) );
			}
		}
	}

	private static function order_rows( array $orders ): void {
		self::rows( array_map( static fn ( \WC_Order $order ): array => array(
			'سفارش #' . $order->get_order_number(), StorePortal::url( 'orders', array( 'id' => $order->get_id() ) ),
			wc_get_order_status_name( $order->get_status() ) . ' · ' . wp_strip_all_tags( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ),
		), $orders ) );
	}

	private static function orders( int $id, bool $submit ): void {
		if ( ! $id ) {
			if ( $submit ) {
				self::create_order();
			}
			if ( isset( $_GET['new'] ) ) {
				echo '<h2>سفارش دستی</h2>';
				StorePortal::form( 'orders' );
				printf( '<input type="hidden" name="order_request" value="%s">', esc_attr( wp_generate_uuid4() ) );
				self::field( 'شناسهٔ مشتری (برای مهمان خالی بگذارید)', 'customer', '', 'number', 'min="1"' );
				self::field( 'نام خریدار', 'first_name' );
				self::field( 'نام خانوادگی خریدار', 'last_name' );
				self::field( 'ایمیل خریدار', 'email', '', 'email' );
				self::textarea( 'شناسه و تعداد اقلام، هر محصول در یک خط، مانند ۱۲:۲', 'items', '' );
				self::submit( 'ایجاد سفارش در انتظار پرداخت' );
			}
			self::add_link( 'orders', 'ثبت سفارش دستی' );
			$page = self::page_number();
			$result = wc_get_orders( array( 'type' => 'shop_order', 'limit' => self::PAGE_SIZE, 'paged' => $page, 'paginate' => true ) );
			self::order_rows( $result->orders );
			StorePortal::pages( 'orders', $page, $result->max_num_pages );
			return;
		}
		$order = wc_get_order( $id );
		if ( ! $order || 'shop_order' !== $order->get_type() ) {
			self::missing();
			return;
		}
		$statuses = wc_get_order_statuses();
		// Refunded is set by WooCommerce when the refundable balance reaches zero.
		unset( $statuses['wc-refunded'] );
		if ( $submit ) {
			if ( 'refund' === self::value( 'action' ) ) {
				self::refund_order( $order );
			}
			$status = self::value( 'status' );
			$current = 'wc-' . $order->get_status();
			if ( $status !== $current && ! isset( $statuses[ $status ] ) ) {
				self::invalid( 'وضعیت سفارش معتبر نیست.' );
			}
			$note = sanitize_textarea_field( self::post( 'note' ) );
			if ( $status !== $current ) {
				$order->update_status( $status );
			}
			if ( '' !== $note ) {
				$order->add_order_note( $note );
			}
			Shipments::save_tracking( $order, self::value( 'tracking' ), ! empty( $_POST['dispatch'] ) );
			self::done( 'orders', $id );
		}
		printf( '<h2>سفارش #%s</h2><dl class="store-card store-summary"><dt>خریدار</dt><dd>%s</dd><dt>تلفن</dt><dd>%s</dd><dt>نشانی ارسال</dt><dd>%s</dd><dt>مبلغ کل</dt><dd>%s</dd></dl>',
			esc_html( $order->get_order_number() ), esc_html( $order->get_formatted_billing_full_name() ),
			esc_html( $order->get_billing_phone() ), wp_kses_post( $order->get_formatted_shipping_address() ?: $order->get_formatted_billing_address() ),
			wp_kses_post( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) )
		);
		echo '<h2>اقلام سفارش</h2><ul class="store-list">';
		foreach ( $order->get_items() as $item ) {
			printf( '<li><span>%s</span><span>تعداد %s</span></li>', esc_html( $item->get_name() ), esc_html( (string) $item->get_quantity() ) );
		}
		echo '</ul>';
		StorePortal::form( 'orders', $id );
		$key = 'wc-' . $order->get_status();
		$statuses[ $key ] ??= wc_get_order_status_name( $key );
		self::select( 'وضعیت سفارش', 'status', $statuses, $key );
		self::field( 'شمارهٔ رهگیری', 'tracking', $order->get_meta( '_luxe_tracking_number' ) );
		if ( ! $order->get_meta( '_luxe_shipped_at' ) ) {
			self::checkbox( 'تحویل به حمل‌کننده انجام شده است', 'dispatch', false );
		}
		self::textarea( 'یادداشت داخلی تازه', 'note', '' );
		self::submit();
		if ( $order->is_paid() && $order->get_remaining_refund_amount() > 0 ) {
			echo '<h2>بازپرداخت</h2>';
			StorePortal::form( 'orders', $id );
			echo '<input type="hidden" name="action" value="refund">';
			wp_nonce_field( self::refund_nonce( $order ), 'refund_nonce' );
			self::field( 'مبلغ بازپرداخت', 'refund_amount', '', 'text', 'inputmode="decimal" required' );
			self::field( 'دلیل بازپرداخت', 'reason', '', 'text', 'required maxlength="250"' );
			$options = array( 'manual' => 'ثبت بازپرداختی که خارج از سایت انجام شده' );
			$gateway = wc_get_payment_gateway_by_order( $order );
			if ( $gateway && $gateway->supports( 'refunds' ) ) {
				$options['gateway'] = 'بازگشت وجه از طریق درگاه سفارش';
			}
			self::select( 'روش بازپرداخت', 'refund_method', $options, 'manual' );
			self::submit( 'ثبت بازپرداخت' );
		}
		$notes = wc_get_order_notes( array( 'order_id' => $id, 'limit' => 20 ) );
		if ( $notes ) {
			echo '<h2>سابقهٔ یادداشت‌ها</h2><ul class="store-list">';
			foreach ( $notes as $note ) {
				printf( '<li><span>%s</span><time>%s</time></li>', esc_html( wp_strip_all_tags( $note->content ) ), esc_html( wc_format_datetime( $note->date_created ) ) );
			}
			echo '</ul>';
		}
	}

	private static function create_order(): never {
		$request = self::value( 'order_request' );
		if ( ! wp_is_uuid( $request, 4 ) ) {
			self::invalid( 'فرم سفارش را دوباره باز کنید.' );
		}
		$key = 'tishin_order_' . get_current_user_id() . '_' . $request;
		$id = 0;
		$locked = StoreLock::run( $key, static function () use ( $key, &$id ): void {
			$id = (int) get_transient( $key );
			if ( ! $id ) {
				$id = self::save_manual_order();
				set_transient( $key, $id, DAY_IN_SECONDS );
			}
		} );
		if ( ! $locked ) {
			self::invalid( 'این سفارش در حال ثبت است.' );
		}
		self::done( 'orders', $id );
	}

	private static function save_manual_order(): int {
		$customer_id = absint( self::value( 'customer' ) );
		$user = $customer_id ? get_userdata( $customer_id ) : null;
		if ( $customer_id && ( ! $user || ! in_array( 'customer', $user->roles, true ) ) ) {
			self::invalid( 'شناسهٔ حساب مشتری معتبر نیست.' );
		}
		$products = array();
		$lines = preg_split( '/\R/', trim( Money::ascii_digits( self::post( 'items' ) ) ) );
		foreach ( $lines as $line ) {
			if ( ! preg_match( '/^\s*([1-9][0-9]*)\s*:\s*([1-9][0-9]{0,5})\s*$/D', $line, $matches ) ) {
				self::invalid( 'شناسهٔ محصول و تعداد را در هر خط به شکل ۱۲:۲ وارد کنید.' );
			}
			$id = (int) $matches[1];
			$products[ $id ] = ( $products[ $id ] ?? 0 ) + (int) $matches[2];
		}
		$items = array();
		foreach ( $products as $id => $quantity ) {
			$product = wc_get_product( $id );
			if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() || ! $product->has_enough_stock( $quantity ) ) {
				self::invalid( 'یکی از اقلام قابل خرید نیست یا موجودی کافی ندارد.' );
			}
			$items[] = array( $product, $quantity );
		}
		$email = self::value( 'email' );
		if ( '' !== $email && ! is_email( $email ) ) {
			self::invalid( 'ایمیل خریدار معتبر نیست.' );
		}
		$order = wc_create_order( array( 'customer_id' => $customer_id, 'created_via' => 'tishin_store_admin' ) );
		if ( is_wp_error( $order ) ) {
			self::invalid( $order->get_error_message() );
		}
		try {
			$order->set_billing_first_name( self::value( 'first_name' ) ?: ( $user?->first_name ?? '' ) );
			$order->set_billing_last_name( self::value( 'last_name' ) ?: ( $user?->last_name ?? '' ) );
			$order->set_billing_email( $email ?: ( $user?->user_email ?? '' ) );
			foreach ( $items as list( $product, $quantity ) ) {
				if ( ! $order->add_product( $product, $quantity ) ) {
					self::invalid( 'ثبت یکی از اقلام سفارش انجام نشد.' );
				}
			}
			$order->calculate_totals();
		} catch ( \Exception $error ) {
			$order->delete( true );
			throw $error;
		}
		return $order->get_id();
	}

	private static function refund_nonce( \WC_Order $order ): string {
		return 'tishin-refund-' . $order->get_id() . '-' . wc_add_number_precision( $order->get_remaining_refund_amount() );
	}

	private static function refund_order( \WC_Order $order ): never {
		$order_id = $order->get_id();
		$amount = (float) wc_format_decimal( self::decimal( 'refund_amount' ), wc_get_price_decimals() );
		$reason = self::value( 'reason' );
		$method = self::value( 'refund_method' );
		if ( $amount <= 0 || $reason === '' || ! in_array( $method, array( 'manual', 'gateway' ), true ) ) {
			self::invalid( 'مبلغ، دلیل و روش بازپرداخت را بررسی کنید.' );
		}
		$locked = StoreLock::run( 'tishin-refund-' . $order_id, static function () use ( $order_id, $amount, $reason, $method ): void {
			$current = wc_get_order( $order_id );
			if ( ! $current || ! $current->is_paid() || $amount > $current->get_remaining_refund_amount()
				|| ! wp_verify_nonce( self::value( 'refund_nonce' ), self::refund_nonce( $current ) ) ) {
				self::invalid( 'اطلاعات بازپرداخت تغییر کرده است. سفارش را دوباره باز کنید.' );
			}
			if ( 'gateway' === $method ) {
				$gateway = wc_get_payment_gateway_by_order( $current );
				if ( ! $gateway || ! $gateway->supports( 'refunds' ) ) {
					self::invalid( 'درگاه سفارش از بازپرداخت پشتیبانی نمی‌کند.' );
				}
			}
			$result = wc_create_refund( array(
				'order_id' => $order_id, 'amount' => $amount, 'reason' => $reason,
				'refund_payment' => 'gateway' === $method, 'restock_items' => false,
			) );
			if ( is_wp_error( $result ) ) {
				self::invalid( $result->get_error_message() );
			}
		} );
		if ( ! $locked ) {
			self::invalid( 'بازپرداخت دیگری برای همین سفارش در حال ثبت است.' );
		}
		self::done( 'orders', $order_id );
	}

	private static function coupons( int $id, bool $submit ): void {
		if ( $id && ( 'shop_coupon' !== get_post_type( $id ) || 'trash' === get_post_status( $id ) ) ) {
			self::missing();
			return;
		}
		$coupon = $id ? new \WC_Coupon( $id ) : new \WC_Coupon();
		$types = wc_get_coupon_types();
		if ( $submit ) {
			$code = wc_format_coupon_code( self::value( 'code' ) );
			$amount = self::decimal( 'amount' );
			$type = self::value( 'discount_type' );
			if ( ! $code || ! isset( $types[ $type ] ) || '' === $amount || ( 'percent' === $type && (float) $amount > 100 ) ) {
				self::invalid( 'کد، نوع و مقدار تخفیف را بررسی کنید.' );
			}
			$duplicate = wc_get_coupon_id_by_code( $code, $id );
			if ( $duplicate ) {
				self::invalid( 'این کد تخفیف قبلاً ثبت شده است.' );
			}
			$expiry = self::value( 'expires' );
			$date = $expiry ? \DateTimeImmutable::createFromFormat( '!Y-m-d', $expiry, wp_timezone() ) : null;
			if ( $expiry && ( ! $date || $date->format( 'Y-m-d' ) !== $expiry ) ) {
				self::invalid( 'تاریخ انقضا معتبر نیست.' );
			}
			$limit = Money::ascii_digits( self::value( 'usage_limit' ) );
			if ( '' !== $limit && ! ctype_digit( $limit ) ) {
				self::invalid( 'سقف استفاده باید عدد صحیح باشد.' );
			}
			$coupon->set_code( $code );
			$coupon->set_discount_type( $type );
			$coupon->set_amount( $amount );
			$coupon->set_description( sanitize_textarea_field( self::post( 'description' ) ) );
			$coupon->set_minimum_amount( self::decimal( 'minimum' ) );
			$coupon->set_individual_use( ! empty( $_POST['individual'] ) );
			$coupon->set_usage_limit( (int) $limit );
			$existing_expiry = $coupon->get_date_expires();
			if ( $expiry !== ( $existing_expiry ? wp_date( 'Y-m-d', $existing_expiry->getTimestamp() ) : '' ) ) {
				$coupon->set_date_expires( $date?->setTime( 23, 59, 59 )->getTimestamp() );
			}
			self::done( 'coupons', $coupon->save() );
		}
		if ( $id || isset( $_GET['new'] ) ) {
			StorePortal::form( 'coupons', $id );
			self::field( 'کد تخفیف', 'code', $coupon->get_code(), 'text', 'required' );
			self::select( 'نوع تخفیف', 'discount_type', $types, $coupon->get_discount_type() );
			self::field( 'مقدار تخفیف', 'amount', $coupon->get_amount(), 'text', 'required inputmode="decimal"' );
			self::field( 'حداقل مبلغ سبد', 'minimum', $coupon->get_minimum_amount(), 'text', 'inputmode="decimal"' );
			self::field( 'سقف تعداد استفاده', 'usage_limit', $coupon->get_usage_limit() ?: '', 'number', 'min="0"' );
			self::field( 'تاریخ انقضا', 'expires', $coupon->get_date_expires() ? wp_date( 'Y-m-d', $coupon->get_date_expires()->getTimestamp() ) : '', 'date' );
			self::checkbox( 'به‌صورت مستقل از کدهای دیگر', 'individual', $coupon->get_individual_use() );
			self::textarea( 'یادداشت کد تخفیف', 'description', $coupon->get_description() );
			self::submit();
		}
		self::add_link( 'coupons', 'افزودن کد تخفیف' );
		$page = self::page_number();
		$query = new \WP_Query( array( 'post_type' => 'shop_coupon', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'posts_per_page' => self::PAGE_SIZE, 'paged' => $page ) );
		self::rows( array_map( static fn ( \WP_Post $post ): array => array(
			$post->post_title, StorePortal::url( 'coupons', array( 'id' => $post->ID ) ), get_post_status_object( $post->post_status )->label,
		), $query->posts ) );
		StorePortal::pages( 'coupons', $page, $query->max_num_pages );
	}

	private static function customers( int $id ): void {
		if ( $id ) {
			$user = get_userdata( $id );
			if ( ! $user || ! in_array( 'customer', $user->roles, true ) ) {
				self::missing();
				return;
			}
			$customer = new \WC_Customer( $id );
			printf( '<dl class="store-card store-summary"><dt>نام</dt><dd>%s</dd><dt>ایمیل</dt><dd>%s</dd><dt>تلفن</dt><dd>%s</dd></dl>', esc_html( $user->display_name ), esc_html( $user->user_email ), esc_html( $customer->get_billing_phone() ) );
			echo '<h2>آخرین سفارش‌های مشتری</h2>';
			self::order_rows( wc_get_orders( array( 'customer_id' => $id, 'type' => 'shop_order', 'limit' => self::PAGE_SIZE ) ) );
			return;
		}
		$page = self::page_number();
		$text = sanitize_text_field( StorePortal::input( 'q', $_GET ) );
		$args = array( 'role' => 'customer', 'number' => self::PAGE_SIZE, 'paged' => $page );
		if ( $text ) {
			$args += array( 'search' => '*' . $text . '*', 'search_columns' => array( 'display_name', 'user_email' ) );
		}
		printf( '<form class="store-tools" action="%s"><label>جستجوی نام یا ایمیل<input name="q" value="%s"></label><button>جستجو</button></form>', esc_url( StorePortal::url( 'customers' ) ), esc_attr( $text ) );
		$query = new \WP_User_Query( $args );
		self::rows( array_map( static fn ( \WP_User $user ): array => array(
			$user->display_name, StorePortal::url( 'customers', array( 'id' => $user->ID ) ), $user->user_email,
		), $query->get_results() ) );
		StorePortal::pages( 'customers', $page, (int) ceil( $query->get_total() / self::PAGE_SIZE ), array( 'q' => $text ) );
	}

	private static function support( int $id, bool $submit ): void {
		if ( $id ) {
			$request = get_post( $id );
			if ( ! $request || Customer::SUPPORT !== $request->post_type || 'private' !== $request->post_status ) {
				self::missing();
				return;
			}
			if ( $submit ) {
				$reply = sanitize_textarea_field( self::post( 'reply' ) );
				if ( mb_strlen( $reply ) > 2500 ) {
					self::invalid( 'پاسخ حداکثر ۲۵۰۰ کاراکتر است.' );
				}
				update_post_meta( $id, '_luxe_support_reply', wp_slash( $reply ) );
				self::done( 'support', $id );
			}
			printf( '<div class="store-card"><h2>%s</h2><p>%s</p></div>', esc_html( $request->post_title ), nl2br( esc_html( $request->post_content ) ) );
			$order_id = absint( get_post_meta( $id, '_luxe_support_order', true ) );
			$order = $order_id ? wc_get_order( $order_id ) : false;
			if ( $order && $order->get_customer_id() === (int) $request->post_author ) {
				printf( '<p><a href="%s">مشاهدهٔ سفارش مرتبط</a></p>', esc_url( StorePortal::url( 'orders', array( 'id' => $order_id ) ) ) );
			}
			StorePortal::form( 'support', $id );
			self::textarea( 'پاسخ خصوصی به مشتری', 'reply', (string) get_post_meta( $id, '_luxe_support_reply', true ) );
			self::submit( 'ارسال پاسخ' );
			return;
		}
		$page = self::page_number();
		$query = new \WP_Query( array( 'post_type' => Customer::SUPPORT, 'post_status' => 'private', 'posts_per_page' => self::PAGE_SIZE, 'paged' => $page ) );
		self::rows( array_map( static fn ( \WP_Post $post ): array => array(
			$post->post_title, StorePortal::url( 'support', array( 'id' => $post->ID ) ),
			get_post_meta( $post->ID, '_luxe_support_reply', true ) ? 'پاسخ داده شده' : 'در انتظار پاسخ',
		), $query->posts ) );
		StorePortal::pages( 'support', $page, $query->max_num_pages );
	}

	private static function reviews( int $id, bool $submit ): void {
		if ( $id ) {
			$comment = get_comment( $id );
			if ( ! $comment || 'product' !== get_post_type( $comment->comment_post_ID ) || ! in_array( $comment->comment_approved, array( '0', '1' ), true ) ) {
				self::missing();
				return;
			}
			if ( $submit ) {
				$status = self::value( 'status' );
				if ( ! in_array( $status, array( 'approve', 'hold' ), true ) ) {
					self::invalid( 'وضعیت دیدگاه معتبر نیست.' );
				}
				wp_set_comment_status( $id, $status );
				self::done( 'reviews', $id );
			}
			printf( '<div class="store-card"><h2>%s</h2><p>%s</p><p>%s</p></div>', esc_html( get_the_title( $comment->comment_post_ID ) ), esc_html( $comment->comment_author ), nl2br( esc_html( $comment->comment_content ) ) );
			StorePortal::form( 'reviews', $id );
			self::select( 'انتشار دیدگاه', 'status', array( 'hold' => 'در انتظار بررسی', 'approve' => 'تأیید و انتشار' ), '1' === $comment->comment_approved ? 'approve' : 'hold' );
			self::submit();
			return;
		}
		$page = self::page_number();
		$args = array( 'post_type' => 'product', 'status' => array( 'approve', 'hold' ) );
		$count = (int) get_comments( $args + array( 'count' => true ) );
		$comments = get_comments( $args + array( 'number' => self::PAGE_SIZE, 'offset' => ( $page - 1 ) * self::PAGE_SIZE ) );
		self::rows( array_map( static fn ( \WP_Comment $comment ): array => array(
			get_the_title( $comment->comment_post_ID ), StorePortal::url( 'reviews', array( 'id' => $comment->comment_ID ) ),
			$comment->comment_author . ' · ' . ( '1' === $comment->comment_approved ? 'منتشرشده' : 'در انتظار بررسی' ),
		), $comments ) );
		StorePortal::pages( 'reviews', $page, (int) ceil( $count / self::PAGE_SIZE ) );
	}

	private static function settings( bool $submit ): void {
		$options = (array) get_option( 'dakhl_theme_options', array() );
		if ( $submit ) {
			update_option( Customer::PRIVACY, mb_substr( sanitize_textarea_field( self::post( 'packaging' ) ), 0, 500 ) );
			if ( 'rokhsar' === get_template() ) {
				$options['header_logo_text'] = self::value( 'header_logo_text' ) ?: get_bloginfo( 'name' );
				$options['header_search_placeholder'] = self::value( 'header_search_placeholder' );
				$options['footer_copyright'] = self::value( 'footer_copyright' );
				update_option( 'dakhl_theme_options', $options );
			}
			self::done( 'settings' );
		}
		StorePortal::form( 'settings' );
		if ( 'rokhsar' === get_template() ) {
			self::field( 'نام نمایشی در سربرگ رخسار', 'header_logo_text', $options['header_logo_text'] ?? get_bloginfo( 'name' ) );
			self::field( 'متن کادر جستجو', 'header_search_placeholder', $options['header_search_placeholder'] ?? '' );
			self::field( 'متن پاورقی', 'footer_copyright', $options['footer_copyright'] ?? '' );
		}
		self::textarea( 'توضیح بسته‌بندی در حساب مشتری', 'packaging', Customer::packaging_note() );
		self::submit();
	}
}
