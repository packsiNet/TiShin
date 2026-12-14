<?php
/**
 * Cart Page - Dakhl Custom Card Layout with 3-Step Checkout Wizard, Multiple Addresses & Dynamic Shipping
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 10.8.0
 */

defined( 'ABSPATH' ) || exit;

// Convert numbers to Persian
function dakhl_fa_num_cart( $num ) {
	$en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
	$fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
	return str_replace( $en, $fa, (string) $num );
}

// Gather cart items for the address panel thumbnail strip
$cart_items_for_preview = array();
foreach ( WC()->cart->get_cart() as $ci_key => $ci ) {
	$ci_product = $ci['data'];
	if ( $ci_product instanceof WC_Product && $ci_product->exists() ) {
		$cart_items_for_preview[] = array(
			'img' => $ci_product->get_image( array( 60, 60 ) ),
			'qty' => $ci['quantity'],
		);
	}
}

// Get WooCommerce Iran provinces
$iran_states = WC()->countries->get_states( 'IR' );
if ( ! $iran_states ) {
	$iran_states = array();
}

// Saved Addresses List & Active Index
$addresses_list = array();
$active_index = 0;

if ( is_user_logged_in() ) {
	$addresses_list = get_user_meta( get_current_user_id(), 'dakhl_saved_addresses_list', true );
	if ( ! is_array( $addresses_list ) || empty( $addresses_list ) ) {
		if ( function_exists('WC') && WC()->session ) {
			$session_addrs = (array) WC()->session->get( 'dakhl_saved_addresses_list', array() );
			if ( ! empty( $session_addrs ) ) {
				$addresses_list = $session_addrs;
				update_user_meta( get_current_user_id(), 'dakhl_saved_addresses_list', $addresses_list );
			}
		}
	}
	if ( ! is_array( $addresses_list ) ) $addresses_list = array();
} else if ( function_exists('WC') && WC()->session ) {
	$addresses_list = (array) WC()->session->get( 'dakhl_saved_addresses_list', array() );
	// Fallback to legacy single address if list is empty but old session exists
	if ( empty($addresses_list) && WC()->session->get( 'dakhl_cart_address_data' ) ) {
		$addresses_list[] = (array) WC()->session->get( 'dakhl_cart_address_data' );
		WC()->session->set('dakhl_saved_addresses_list', $addresses_list);
	}
}

if ( function_exists('WC') && WC()->session ) {
	$active_index = (int) WC()->session->get( 'dakhl_active_address_index', 0 );
}

$saved_addr             = isset($addresses_list[$active_index]) ? $addresses_list[$active_index] : array();
$postcode_required      = \Dakhl\Core\Helper::get_option( 'checkout_postcode_required', '1' );
$national_code_enable   = \Dakhl\Core\Helper::get_option( 'checkout_national_code_enable', '1' );
$national_code_required = \Dakhl\Core\Helper::get_option( 'checkout_national_code_required', '1' );
$plaque_enable          = \Dakhl\Core\Helper::get_option( 'checkout_plaque_enable', '1' );
$plaque_required        = \Dakhl\Core\Helper::get_option( 'checkout_plaque_required', '1' );
$unit_enable            = \Dakhl\Core\Helper::get_option( 'checkout_unit_enable', '1' );
$unit_required          = \Dakhl\Core\Helper::get_option( 'checkout_unit_required', '0' );
$address_required       = \Dakhl\Core\Helper::get_option( 'checkout_address_required', '1' );
$name_required          = \Dakhl\Core\Helper::get_option( 'checkout_name_required', '1' );

// Sync saved address to WooCommerce Customer for accurate shipping calculation
if ( !empty($saved_addr) && function_exists('WC') && WC()->customer ) {
	WC()->customer->set_shipping_country('IR');
	WC()->customer->set_billing_country('IR');
	$st = !empty($saved_addr['province']) ? $saved_addr['province'] : (!empty($saved_addr['state']) ? $saved_addr['state'] : '');
	if ( class_exists( '\Dakhl\Core\WooCommerceCustomizations' ) ) {
		$st = \Dakhl\Core\WooCommerceCustomizations::normalize_iran_state( $st );
	}
	if ($st) {
		WC()->customer->set_shipping_state($st);
		WC()->customer->set_billing_state($st);
	}
	if (!empty($saved_addr['city'])) {
		WC()->customer->set_shipping_city($saved_addr['city']);
		WC()->customer->set_billing_city($saved_addr['city']);
	}
	if (!empty($saved_addr['postcode'])) {
		WC()->customer->set_shipping_postcode($saved_addr['postcode']);
		WC()->customer->set_billing_postcode($saved_addr['postcode']);
	}
	WC()->customer->save();
}

// Force reset stale shipping session cache while preserving user chosen method
$cart_needs_shipping = function_exists('WC') && WC()->cart && WC()->cart->needs_shipping();

if ( $cart_needs_shipping ) {
	$saved_chosen = (function_exists('WC') && WC()->session) ? (array) WC()->session->get('chosen_shipping_methods', array()) : array();
	$saved_chosen_id = !empty($saved_chosen) ? $saved_chosen[0] : '';

	if ( !empty($saved_chosen_id) ) {
		add_filter('woocommerce_shipping_chosen_method', function( $default, $rates, $chosen = '' ) use ($saved_chosen_id) {
			$target = !empty($chosen) ? $chosen : $saved_chosen_id;
			if ( !empty($target) && isset($rates[$target]) ) {
				return $target;
			}
			return $default;
		}, 9999, 3);
	}

	if ( WC()->shipping() ) {
		WC()->shipping()->reset_shipping();
	}
	if ( WC()->session ) {
		for ( $i = 0; $i < 5; $i++ ) {
			WC()->session->__unset( 'shipping_for_package_' . $i );
			WC()->session->set( 'shipping_for_package_' . $i, null );
		}
	}
	if ( WC()->cart ) {
		WC()->cart->calculate_shipping();
		WC()->cart->calculate_totals();
	}

	if ( !empty($saved_chosen_id) && function_exists('WC') && WC()->session ) {
		WC()->session->set('chosen_shipping_methods', array($saved_chosen_id));
	}

	$shipping_packages = (function_exists('WC') && WC()->shipping()) ? WC()->shipping()->get_packages() : array();
	if ( empty($shipping_packages) && function_exists('WC') && WC()->cart ) {
		$packages = WC()->cart->get_shipping_packages();
		$shipping_packages = WC()->shipping()->calculate_shipping( $packages );
	}

	$shipping_rates = array();
	if ( !empty($shipping_packages) ) {
		foreach ( $shipping_packages as $pkg ) {
			if ( !empty($pkg['rates']) ) {
				foreach ( $pkg['rates'] as $r_id => $r_obj ) {
					$shipping_rates[$r_id] = $r_obj;
				}
			}
		}
	}

	// Fallback: If no shipping rates found from matched packages, fetch all enabled methods from WooCommerce zones directly
	if ( empty($shipping_rates) && class_exists('WC_Shipping_Zones') && function_exists('WC') && WC()->cart ) {
		$zones = WC_Shipping_Zones::get_zones();
		$zones[] = array( 'zone_id' => 0 ); // Include default zone (locations not covered)
		$fallback_state = !empty($saved_addr['province']) ? $saved_addr['province'] : (!empty($saved_addr['state']) ? $saved_addr['state'] : '');
		$fallback_state = \Dakhl\Core\WooCommerceCustomizations::normalize_iran_state($fallback_state);
		$fallback_city = $saved_addr['city'] ?? '';
		$dummy_pkg = array(
			'contents' => WC()->cart->get_cart(),
			'contents_cost' => WC()->cart->get_cart_contents_total(),
			'applied_coupons' => WC()->cart->get_applied_coupons(),
			'user' => array( 'ID' => get_current_user_id() ),
			'destination' => array(
				'country' => 'IR',
				'state' => $fallback_state,
				'postcode' => $saved_addr['postcode'] ?? '',
				'city' => $fallback_city,
				'address' => $saved_addr['full_address'] ?? '',
				'address_2' => '',
			),
		);
		foreach ( $zones as $z_data ) {
			$zid = is_array($z_data) ? ($z_data['zone_id'] ?? $z_data['id'] ?? 0) : 0;
			$zone_obj = new WC_Shipping_Zone($zid);
			$enabled_methods = $zone_obj->get_shipping_methods( true );
			foreach ( $enabled_methods as $em ) {
				if ( $em->is_available( $dummy_pkg ) ) {
					$em->calculate_shipping( $dummy_pkg );
					if ( !empty($em->rates) ) {
						foreach ( $em->rates as $em_rate ) {
							$shipping_rates[$em_rate->get_id()] = $em_rate;
						}
					}
				}
			}
		}
	}

	if ( !empty($shipping_rates) ) {
		$shipping_rates = apply_filters('woocommerce_package_rates', $shipping_rates, isset($dummy_pkg) ? $dummy_pkg : array());
	}

	// Chosen Shipping Rate
	$chosen_methods = (function_exists('WC') && WC()->session) ? WC()->session->get('chosen_shipping_methods', array()) : array();
	$chosen_method_id = !empty($chosen_methods) ? $chosen_methods[0] : '';

	// Prefer Free Shipping rate if threshold is reached
	$fs_data = class_exists('\Dakhl\Core\WooCommerceCustomizations') ? \Dakhl\Core\WooCommerceCustomizations::get_free_shipping_threshold_data() : null;
	if ($fs_data && $fs_data['is_reached'] && !empty($shipping_rates)) {
		foreach ($shipping_rates as $rid => $r_obj) {
			if (class_exists('\Dakhl\Core\WooCommerceCustomizations') && \Dakhl\Core\WooCommerceCustomizations::is_rate_free_shipping($rid, $r_obj->get_label())) {
				if (empty($chosen_method_id) || !(\Dakhl\Core\WooCommerceCustomizations::is_rate_free_shipping($chosen_method_id, isset($shipping_rates[$chosen_method_id]) ? $shipping_rates[$chosen_method_id]->get_label() : ''))) {
					$chosen_method_id = $rid;
					if (function_exists('WC') && WC()->session) {
						WC()->session->set('chosen_shipping_methods', array($chosen_method_id));
					}
				}
				break;
			}
		}
	}
} else {
	if ( function_exists('WC') && WC()->session ) {
		WC()->session->set('chosen_shipping_methods', array());
	}
	$shipping_packages = array();
	$shipping_rates = array();
	$chosen_method_id = '';
}

// Get available payment gateways dynamically from WooCommerce
$available_gateways = array();
if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
	$available_gateways = WC()->payment_gateways()->get_available_payment_gateways();
}

$chosen_gateway_id = '';
if ( function_exists( 'WC' ) && WC()->session ) {
	$chosen_gateway_id = WC()->session->get( 'chosen_payment_method' );
	if ( empty( $chosen_gateway_id ) && ! empty( $available_gateways ) ) {
		$chosen_gateway_id = array_key_first( $available_gateways );
		WC()->session->set( 'chosen_payment_method', $chosen_gateway_id );
	}
}

do_action( 'woocommerce_before_cart' ); ?>

<!-- Progress Bar -->
<div class="dakhl-cart-progress">
	<div class="dakhl-cart-progress-inner">
		<div class="dakhl-progress-step active" id="dkprog-step1">
			<div class="dakhl-progress-icon">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
					<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
					<path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
				</svg>
			</div>
			<span>سبد خرید</span>
		</div>
		<div class="dakhl-progress-line" id="dkprog-line1"></div>
		<?php if ( function_exists('WC') && WC()->cart && WC()->cart->needs_shipping() ) : ?>
		<div class="dakhl-progress-step" id="dkprog-step2">
			<div class="dakhl-progress-icon">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
					<rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/>
					<circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
				</svg>
			</div>
			<span>ارسال</span>
		</div>
		<div class="dakhl-progress-line" id="dkprog-line2"></div>
		<?php endif; ?>
		<div class="dakhl-progress-step" id="dkprog-step3">
			<div class="dakhl-progress-icon">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
					<rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
					<line x1="1" y1="10" x2="23" y2="10"/>
				</svg>
			</div>
			<span>پرداخت</span>
		</div>
	</div>
</div>

<!-- Two-column wrapper -->
<div class="dakhl-cart-two-col">

	<!-- RIGHT column: Cart Items OR Address/Shipping Panel OR Payment Gateways -->
	<div class="dakhl-cart-main-col">

		<!-- STATE 1: Cart Form (default) -->
		<div id="dkc-state-cart">
			<form class="woocommerce-cart-form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
				<?php do_action( 'woocommerce_before_cart_table' ); ?>

				<!-- Free Shipping Progress Bar (Cart Page) -->
				<?php if ( class_exists('\Dakhl\Core\WooCommerceCustomizations') ) : ?>
					<?php \Dakhl\Core\WooCommerceCustomizations::render_free_shipping_progress_bar('cart'); ?>
				<?php endif; ?>

				<div class="dakhl-cart-header-bar">
					<div class="dakhl-cart-header-title">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
							<path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
							<line x1="3" y1="6" x2="21" y2="6"></line>
							<path d="M16 10a4 4 0 0 1-8 0"></path>
						</svg>
						<span class="dakhl-cart-header-text">سبد خرید شما</span>
						<span class="dakhl-cart-count-badge"><?php echo esc_html( dakhl_fa_num_cart( WC()->cart->get_cart_contents_count() ) ); ?> کالا</span>
					</div>
					<button type="button" class="dakhl-cart-clear-all-btn" id="dkc-clear-cart-btn" title="حذف تمام کالاها از سبد خرید">
						<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
							<polyline points="3 6 5 6 21 6"></polyline>
							<path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
							<line x1="10" y1="11" x2="10" y2="17"></line>
							<line x1="14" y1="11" x2="14" y2="17"></line>
						</svg>
						<span>حذف یکجای سبد خرید</span>
					</button>
				</div>

				<div class="dakhl-cart-items-list">
					<?php do_action( 'woocommerce_before_cart_contents' ); ?>

					<?php
					foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
						$_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
						$product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );
						$visible    = apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key );

						if ( $_product instanceof WC_Product && $_product->exists() && $cart_item['quantity'] > 0 && $visible ) {
							$product_name      = apply_filters( 'woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key );
							$product_permalink = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
							$thumbnail         = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image( 'woocommerce_thumbnail' ), $cart_item, $cart_item_key );

							// Brand
							$brand_name = '';
							$brands = wc_get_product_terms( $product_id, 'product_brand', array( 'fields' => 'names' ) );
							if ( is_wp_error( $brands ) || empty( $brands ) ) {
								$brands = wc_get_product_terms( $product_id, 'pwb-brand', array( 'fields' => 'names' ) );
							}
							if ( ! is_wp_error( $brands ) && ! empty( $brands ) ) {
								$brand_name = $brands[0];
							} else {
								$brand_terms = get_the_terms( $product_id, 'product_cat' );
								if ( $brand_terms && ! is_wp_error( $brand_terms ) ) {
									$brand_name = $brand_terms[0]->name;
								}
							}

							// Discount
							$regular_price = (float) $_product->get_regular_price();
							$sale_price    = (float) $_product->get_price();
							$is_on_sale    = $regular_price > 0 && $sale_price > 0 && $regular_price > $sale_price;

							$discount_html = '';
							if ( $is_on_sale ) {
								$pct  = round( ( ( $regular_price - $sale_price ) / $regular_price ) * 100 );
								$discount_html = '<span class="dkc-badge">' . dakhl_fa_num_cart( $pct ) . '٪</span>';
							}

							$price_html = $is_on_sale
								? '<del>' . wc_price( $regular_price ) . '</del><ins>' . wc_price( $sale_price ) . '</ins>'
								: '<span class="dkc-price-single">' . WC()->cart->get_product_price( $_product ) . '</span>';

							$min_qty  = $_product->is_sold_individually() ? 1 : 0;
							$max_qty  = $_product->is_sold_individually() ? 1 : $_product->get_max_purchase_quantity();
							if ( $max_qty <= 0 ) {
								$max_qty = 9999;
							}
							$item_data = wc_get_formatted_cart_item_data( $cart_item );
							?>

							<div class="dkc-item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>" data-cart-item-key="<?php echo esc_attr( $cart_item_key ); ?>">
								<div class="dkc-item-header">
									<div class="dkc-item-img">
										<?php if ( $product_permalink ) : ?><a href="<?php echo esc_url( $product_permalink ); ?>"><?php echo $thumbnail; ?></a><?php else : echo $thumbnail; endif; ?>
									</div>
									<div class="dkc-item-info">
										<?php if ( $brand_name ) : ?><div class="dkc-item-brand"><?php echo esc_html( $brand_name ); ?></div><?php endif; ?>
										<h3 class="dkc-item-name">
											<?php if ( $product_permalink ) : ?><a href="<?php echo esc_url( $product_permalink ); ?>"><?php echo wp_kses_post( $product_name ); ?></a><?php else : echo wp_kses_post( $product_name ); endif; ?>
										</h3>
										<?php if ( $item_data ) : ?><div class="dkc-item-meta"><?php echo $item_data; ?></div><?php endif; ?>
										<?php do_action( 'woocommerce_after_cart_item_name', $cart_item, $cart_item_key ); ?>
									</div>
								</div>
								
								<div class="dkc-item-bottom">
									<div class="dkc-actions">
										<div class="dkc-stepper-capsule" data-cart-item-key="<?php echo esc_attr( $cart_item_key ); ?>" data-max="<?php echo esc_attr( $max_qty ); ?>" data-min="<?php echo esc_attr( $min_qty ); ?>">
											<button type="button" class="dkc-stepper-btn dkc-stepper-plus" aria-label="افزایش">+</button>
											<span class="dkc-stepper-num"><?php echo dakhl_fa_num_cart( $cart_item['quantity'] ); ?></span>
											<button type="button" class="dkc-stepper-btn dkc-stepper-minus <?php echo $cart_item['quantity'] <= 1 ? 'is-trash' : ''; ?>" aria-label="<?php echo $cart_item['quantity'] <= 1 ? 'حذف' : 'کاهش'; ?>">
												<?php if ( $cart_item['quantity'] <= 1 ) : ?>
													<svg class="dkc-trash-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
												<?php else : ?>
													<span class="dkc-minus-icon">−</span>
												<?php endif; ?>
											</button>
											<input type="hidden" class="qty" name="cart[<?php echo esc_attr( $cart_item_key ); ?>][qty]" value="<?php echo esc_attr( $cart_item['quantity'] ); ?>">
										</div>
									</div>
									<div class="dkc-price-area">
										<?php if ( $is_on_sale ) : ?>
											<div class="dkc-price-top">
												<span class="dkc-badge"><?php echo dakhl_fa_num_cart( $pct ); ?>٪</span>
												<del><?php echo wc_price( $regular_price ); ?></del>
											</div>
											<div class="dkc-price-bottom">
												<ins><?php echo wc_price( $sale_price ); ?></ins>
											</div>
										<?php else : ?>
											<div class="dkc-price-bottom">
												<span class="dkc-price-single"><?php echo WC()->cart->get_product_price( $_product ); ?></span>
											</div>
										<?php endif; ?>
									</div>
								</div>
							</div>
							<?php
						}
					}
					?>

					<?php do_action( 'woocommerce_cart_contents' ); ?>
				</div>

				<button type="submit" name="update_cart" id="dkc-update-cart-btn" value="update" style="display:none;"></button>
				<?php do_action( 'woocommerce_cart_actions' ); ?>
				<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
				<?php do_action( 'woocommerce_after_cart_contents' ); ?>
				<?php do_action( 'woocommerce_after_cart_table' ); ?>
			</form>
		</div><!-- /#dkc-state-cart -->

		<?php if ( $cart_needs_shipping ) : ?>
		<!-- STATE 2: Address & Shipping & Delivery Time Selection -->
		<div id="dkc-state-address" style="display:none;">
			<div class="dkca-panel">
				<!-- آدرس شما -->
				<div class="dkca-section dkca-address-section">
					<div class="dkca-section-header">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
							<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
							<circle cx="12" cy="10" r="3"></circle>
						</svg>
						<span>آدرس شما</span>
					</div>

					<!-- Empty State -->
					<div id="dkca-addr-empty" class="dkca-addr-empty-state" style="<?php echo !empty($saved_addr['full_address']) ? 'display:none;' : ''; ?>">
						<p class="dkca-hint-center">برای ادامه فرایند خرید، ابتدا آدرس دریافت را وارد کنید.</p>
						<button type="button" class="dkca-add-addr-btn-center" id="dkca-open-modal-center">افزودن آدرس</button>
					</div>

					<!-- Filled Address State -->
					<div id="dkca-addr-filled" style="<?php echo empty($saved_addr['full_address']) ? 'display:none;' : ''; ?>">
						<div class="dkca-card-display">
							<div class="dkca-card-top">
								<div class="dkca-card-address-text" id="dkca-disp-address">
									<?php echo esc_html( $saved_addr['full_address'] ?? '' ); ?>
									<?php if (!empty($saved_addr['plaque'])) echo '، پلاک ' . esc_html(dakhl_fa_num_cart($saved_addr['plaque'])); ?>
									<?php if (!empty($saved_addr['unit'])) echo '، واحد ' . esc_html(dakhl_fa_num_cart($saved_addr['unit'])); ?>
								</div>
								<button type="button" class="dkca-card-edit-btn" id="dkca-change-addr">
									<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
									تغییر آدرس
								</button>
							</div>
							<div class="dkca-card-recipient" id="dkca-disp-recipient">
								گیرنده: <?php echo esc_html( (!empty($saved_addr['other_recipient']) && !empty($saved_addr['recipient_name'])) ? $saved_addr['recipient_name'] : (($saved_addr['first_name'] ?? '') . ' ' . ($saved_addr['last_name'] ?? '')) ); ?>
							</div>
						</div>
					</div>
				</div>

				<!-- ارسال (Dynamic Shipping Methods) -->
				<div class="dkca-section dkca-shipping-section" id="dkca-shipping-section">
					<div class="dkca-section-header dkca-ship-header">
						<span>روش و هزینه ارسال</span>
					</div>

					<div class="dkca-ship-methods-list" id="dkca-ship-methods-list">
						<?php if ( !empty($shipping_rates) ) : 
							$first_rate_id = array_key_first($shipping_rates);
							$actual_chosen_id = (!empty($chosen_method_id) && isset($shipping_rates[$chosen_method_id])) ? $chosen_method_id : $first_rate_id;
							if ( (empty($chosen_method_id) || !isset($shipping_rates[$chosen_method_id])) && function_exists('WC') && WC()->session ) {
								WC()->session->set('chosen_shipping_methods', array($actual_chosen_id));
							}
							?>
							<?php foreach ( $shipping_rates as $rate_id => $rate ) : 
								$is_checked = ($actual_chosen_id === $rate_id);
								$raw_label = $rate->get_label();
								if ( strtolower(trim($raw_label)) === 'free shipping' || strtolower(trim($raw_label)) === 'free_shipping' ) {
									$rate_label = 'ارسال رایگان';
								} elseif ( strtolower(trim($raw_label)) === 'flat rate' || strtolower(trim($raw_label)) === 'flat_rate' ) {
									$rate_label = 'پست پیشتاز';
								} else {
									$rate_label = $raw_label;
								}
								$cost = (float) $rate->get_cost();
								$badge_info = class_exists('\Dakhl\Core\WooCommerceCustomizations') ? \Dakhl\Core\WooCommerceCustomizations::get_shipping_badge_info($rate_id, $rate_label, $cost) : [
									'has_badge' => ($cost <= 0),
									'text' => 'رایگان',
									'class' => 'dkca-ship-cost-free',
									'is_custom' => false,
								];
								?>
								<label class="dkca-ship-method-card <?php echo $is_checked ? 'active' : ''; ?>">
                                    <input type="radio" name="dkca_shipping_method[0]" data-index="0" value="<?php echo esc_attr($rate_id); ?>" class="dkca-shipping-radio" <?php checked($is_checked, true); ?> style="display:none;" />
                                    <div class="dkca-ship-method-right">
										<div class="dkca-ship-icon-badge">
											<?php echo class_exists('\Dakhl\Core\WooCommerceCustomizations') ? \Dakhl\Core\WooCommerceCustomizations::get_shipping_method_icon_svg($rate_id, $rate_label) : '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.24-4.05a1 1 0 0 0-.78-.38H14v10"/><circle cx="7" cy="18" r="2.5"/><circle cx="17" cy="18" r="2.5"/></svg>'; ?>
										</div>
                                        <div class="dkca-ship-method-info">
                                             <div class="dkca-ship-method-title"><?php echo esc_html( $rate_label ); ?></div>
                                        </div>
                                    </div>
									<div class="dkca-ship-cost">
										<?php if ( ! empty($badge_info['has_badge']) && ! empty($badge_info['is_custom']) ) : ?>
											<span class="<?php echo esc_attr($badge_info['class']); ?>"><?php echo esc_html($badge_info['text']); ?></span>
										<?php endif; ?>
										<?php if ( $cost > 0 ) : ?>
											<span class="dkca-ship-cost-amount"><?php echo esc_html( dakhl_fa_num_cart( number_format_i18n( $cost ) ) ); ?></span>
											<?php echo dakhl_toman_svg(); ?>
										<?php elseif ( ! empty($badge_info['has_badge']) && empty($badge_info['is_custom']) ) : ?>
											<span class="<?php echo esc_attr($badge_info['class']); ?>"><?php echo esc_html($badge_info['text']); ?></span>
										<?php endif; ?>
									</div>
								</label>
							<?php endforeach; ?>
						<?php else : ?>
							<div class="dkca-ship-method-info" style="opacity: 0.6; margin-top: 15px;">
								<div class="dkca-ship-method-line">
									<span>در حال دریافت شیوه‌های ارسال...</span>
								</div>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div><!-- /#dkc-state-address -->
		<?php endif; ?>

		<!-- STATE 3: Payment Gateways -->
		<div id="dkc-state-payment" style="display:none;">
			<div class="dkcp-panel">
				<!-- شیوه پرداخت (Dynamic WooCommerce Gateways) -->
				<div class="dkcp-section dkcp-gateways-section">
					<div class="dkcp-section-header">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="20" height="20">
							<rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
							<line x1="1" y1="10" x2="23" y2="10"/>
						</svg>
						<span>شیوه پرداخت</span>
					</div>

					<div class="dkcp-gateways-list">
						<?php
						$current_user_id     = get_current_user_id();
						$user_wallet_balance = ( $current_user_id && class_exists( '\Dakhl\Core\WalletDB' ) ) ? \Dakhl\Core\WalletDB::get_balance( $current_user_id ) : 0;
						$cart_grand_total    = WC()->cart ? floatval( WC()->cart->total ) : 0;
						if ( $cart_grand_total <= 0 && WC()->cart ) {
							$cart_grand_total = (float) WC()->cart->get_total( 'edit' );
						}

						if ( ! empty( $available_gateways ) ) :
							$g_idx = 0;
							foreach ( $available_gateways as $gateway ) :
								$g_idx++;
								$checked = ( $gateway->id === $chosen_gateway_id || ( empty( $chosen_gateway_id ) && $g_idx === 1 ) ) ? 'checked' : '';
								$is_wallet = ( $gateway->id === 'rokhsar_wallet' );
								$is_wallet_sufficient = ( $user_wallet_balance >= $cart_grand_total && $cart_grand_total > 0 );
								?>
								<label class="dkcp-gateway-card <?php echo $checked ? 'active' : ''; ?> <?php echo $is_wallet ? 'dkcp-gateway-wallet' : ''; ?>" data-gateway="<?php echo esc_attr( $gateway->id ); ?>">
									<input type="radio" name="payment_gateway" value="<?php echo esc_attr( $gateway->id ); ?>" <?php echo $checked; ?> style="display:none;" />
									<div class="dkcp-gateway-right">
										<div class="dkcp-gateway-icon-badge">
											<?php if ( $is_wallet ) : ?>
												<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4z"/></svg>
											<?php else : ?>
												<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
											<?php endif; ?>
										</div>
										<div class="dkcp-gateway-info">
											<div class="dkcp-gateway-title">
												<span><?php echo esc_html( $gateway->get_title() ); ?></span>
												<?php if ( class_exists( '\Dakhl\Core\GatewayFeeDiscount' ) ) {
													echo \Dakhl\Core\GatewayFeeDiscount::get_badge_html( $gateway->id );
												} ?>
												<?php if ( $is_wallet ) : ?>
													<span class="dakhl-gw-badge <?php echo $is_wallet_sufficient ? 'dakhl-gw-badge-discount' : 'dakhl-gw-badge-fee'; ?>" title="موجودی فعلی کیف پول شما">
														موجودی: <?php echo dakhl_fa_num_cart( number_format_i18n( $user_wallet_balance ) ); ?> تومان
													</span>
												<?php endif; ?>
											</div>
											<?php if ( $gateway->get_description() ) : ?>
												<div class="dkcp-gateway-desc"><?php echo wp_kses_post( $gateway->get_description() ); ?></div>
											<?php endif; ?>
										</div>
									</div>
									<?php if ( $gateway->get_icon() ) : ?>
										<div class="dkcp-gateway-icon"><?php echo $gateway->get_icon(); ?></div>
									<?php endif; ?>
								</label>
							<?php endforeach; ?>
						<?php else : ?>
							<!-- Fallback default gateways -->
							<label class="dkcp-gateway-card active">
								<input type="radio" name="payment_gateway" value="zarinpal" checked style="display:none;" />
								<div class="dkcp-gateway-right">
									<div class="dkcp-gateway-icon-badge">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
									</div>
									<div class="dkcp-gateway-info">
										<div class="dkcp-gateway-title">درگاه پرداخت اینترنتی</div>
										<div class="dkcp-gateway-desc">تمامی کارت‌های عضو شتاب</div>
									</div>
								</div>
								<div class="dkcp-gateway-icon">
									<svg viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="1.8" width="28" height="28"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
								</div>
							</label>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div><!-- /#dkc-state-payment -->

	</div><!-- /.dakhl-cart-main-col -->

	<!-- LEFT sidebar: Totals -->
	<div class="dakhl-cart-sidebar">
		<?php
		remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
		do_action( 'woocommerce_cart_collaterals' );
		?>
	</div>

</div><!-- /.dakhl-cart-two-col -->

<!-- ===== 1. Address List Modal (تغییر آدرس) ===== -->
<div class="dkca-modal" id="dkca-address-list-modal" aria-hidden="true">
	<div class="dkca-modal-overlay dkca-close-list"></div>
	<div class="dkca-modal-box" role="dialog" aria-modal="true" dir="rtl" style="max-width: 500px; padding: 24px;">
		
		<!-- Modal Header -->
		<div class="dkca-modal-header" style="margin-bottom: 24px;">
			<h3 class="dkca-modal-title" style="padding-left:0; font-size: 18px;">آدرس‌ها</h3>
			<div class="dkca-header-actions">
				<button type="button" class="dkca-modal-close dkca-close-list" aria-label="بستن">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
				</button>
			</div>
		</div>

		<div class="dkcal-list-container">
			<!-- Add New Address Button -->
			<button type="button" class="dkcal-add-new-btn" id="dkcal-add-new-btn">
				<div class="dkcal-add-icon">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
				</div>
				<span class="dkcal-add-text">افزودن آدرس جدید</span>
			</button>

			<!-- Saved Addresses List -->
			<div class="dkcal-saved-list">
				<?php 
				if (!empty($addresses_list)) {
					foreach ($addresses_list as $index => $address) {
						$is_active = ($index === $active_index);
						$full_str = esc_html($address['full_address'] ?? '');
						if (!empty($address['plaque'])) $full_str .= '، پلاک ' . esc_html(dakhl_fa_num_cart($address['plaque']));
						if (!empty($address['unit'])) $full_str .= '، واحد ' . esc_html(dakhl_fa_num_cart($address['unit']));
						
						$rec_name = (!empty($address['other_recipient']) && !empty($address['recipient_name'])) ? $address['recipient_name'] : (($address['first_name'] ?? '') . ' ' . ($address['last_name'] ?? ''));
                        $json_data = htmlspecialchars(wp_json_encode($address), ENT_QUOTES, 'UTF-8');
						?>
						<div class="dkcal-addr-card <?php echo $is_active ? 'active' : ''; ?>" data-index="<?php echo esc_attr($index); ?>">
							<label class="dkcal-addr-card-label">
								<div class="dkcp-gateway-radio">
									<input type="radio" name="dkca_active_address" value="<?php echo esc_attr($index); ?>" <?php checked($is_active, true); ?> />
									<span class="dkcp-radio-custom"></span>
								</div>
								<div class="dkcal-addr-info">
									<div class="dkcal-addr-text"><?php echo $full_str; ?></div>
								</div>
							</label>
                            <div class="dkcal-addr-footer">
                                <button type="button" class="dkcal-addr-edit-btn" data-index="<?php echo esc_attr($index); ?>" data-address="<?php echo $json_data; ?>">ویرایش</button>
                                <div class="dkcal-addr-recipient">گیرنده: <?php echo esc_html($rec_name); ?></div>
                            </div>
						</div>
						<?php
					}
				}
				?>
			</div>
		</div>
	</div>
</div>

<!-- ===== 2. Add/Edit Address Modal (Multi-Step) ===== -->
<div class="dkca-modal" id="dkca-modal" aria-hidden="true">
	<div class="dkca-modal-overlay" id="dkca-overlay"></div>
	<div class="dkca-modal-box dkca-is-step-1" role="dialog" aria-modal="true" dir="rtl">
		
		<!-- Modal Header -->
		<div class="dkca-modal-header">
			<h3 class="dkca-modal-title" id="dkca-modal-title">افزودن آدرس پستی</h3>
			<div class="dkca-header-actions">
				<button type="button" class="dkca-modal-back" id="dkca-back" aria-label="بازگشت" style="display:none;">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
				</button>
				<button type="button" class="dkca-modal-close" id="dkca-close" aria-label="بستن">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
				</button>
			</div>
		</div>

		<!-- STEP 1: Province & City Selection -->
		<div class="dkca-modal-step" id="dkca-step-1">
			<div class="dkca-modal-fields">
				<div class="dkca-field">
					<label for="dkca-province">استان*</label>
					<div class="dkca-select-wrap">
						<select id="dkca-province" name="dkca_province">
							<option value="">انتخاب کنید</option>
							<?php foreach ( $iran_states as $code => $name ) : ?>
								<option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $name ); ?></option>
							<?php endforeach; ?>
						</select>
						<svg class="dkca-select-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg>
					</div>
				</div>
				<div class="dkca-field">
					<label for="dkca-city">شهر*</label>
					<div class="dkca-select-wrap">
						<select id="dkca-city" name="dkca_city" disabled>
							<option value="">انتخاب کنید</option>
						</select>
						<svg class="dkca-select-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg>
					</div>
				</div>
			</div>
			<p class="dkca-modal-note">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
				پس از تایید استان و شهر، می‌توانید جزئیات آدرس پستی را وارد کنید.
			</p>
			<button type="button" class="dkca-modal-submit" id="dkca-step1-next" disabled>تایید و ادامه</button>
		</div>

		<!-- STEP 2: Complete Details (تکمیل جزئیات) -->
		<div class="dkca-modal-step" id="dkca-step-2" style="display:none;">
			<form id="dkca-details-form" onsubmit="return false;">
				<!-- Row 1: First Name & Last Name -->
				<div class="dkca-grid-2">
					<div class="dkca-field">
						<label for="dkca-first-name">نام<?php echo $name_required === '1' ? '*' : ''; ?></label>
						<input type="text" id="dkca-first-name" name="first_name" <?php echo $name_required === '1' ? 'required' : ''; ?> value="" />
					</div>
					<div class="dkca-field">
						<label for="dkca-last-name">نام خانوادگی<?php echo $name_required === '1' ? '*' : ''; ?></label>
						<input type="text" id="dkca-last-name" name="last_name" <?php echo $name_required === '1' ? 'required' : ''; ?> value="" />
					</div>
				</div>

				<!-- Row 2: National Code & Fida Code (Conditional Grid) -->
				<?php if ($national_code_enable === '1') : ?>
				<div class="dkca-field-group" id="dkca-national-code-group">
					<div id="dkca-nat-container" class="dkca-nat-single">
						<div class="dkca-field dkca-field-national">
							<label for="dkca-national-code" id="dkca-nat-label">کد ملی خریدار<?php echo $national_code_required === '1' ? '*' : ''; ?></label>
							<div class="dkca-input-counter-wrap">
								<input type="text" id="dkca-national-code" name="national_code" maxlength="10" <?php echo $national_code_required === '1' ? 'required' : ''; ?> value="" />
								<span class="dkca-counter" id="dkca-nat-counter">۰/۱۰</span>
							</div>
						</div>

						<div class="dkca-field" id="dkca-fida-field" style="display:none;">
							<label for="dkca-fida-code">کد فراگیر / کد اختصاصی (فیدا)<?php echo $national_code_required === '1' ? '*' : ''; ?></label>
							<input type="text" id="dkca-fida-code" name="fida_code" value="" />
						</div>
					</div>

					<label class="dkca-checkbox-label">
						<input type="checkbox" id="dkca-foreign" name="is_foreign" />
						<span>اتباع غیرایرانی هستم.</span>
					</label>
				</div>
				<?php endif; ?>

				<!-- Row 3: Full Postal Address -->
				<div class="dkca-field">
					<label for="dkca-full-address">آدرس کامل پستی<?php echo $address_required === '1' ? '*' : ''; ?></label>
					<textarea id="dkca-full-address" name="full_address" rows="3" <?php echo $address_required === '1' ? 'required' : ''; ?>></textarea>
					<span class="dkca-subtext">لطفا آدرس خود را کامل و دقیق وارد کنید<?php echo $address_required !== '1' ? ' (اختیاری)' : ''; ?>.</span>
				</div>

				<!-- Row 4: Plaque, Unit, Postal Code -->
				<?php
				$row4_cols = 1;
				if ($plaque_enable === '1') $row4_cols++;
				if ($unit_enable === '1') $row4_cols++;
				$grid_class = ($row4_cols === 3) ? 'dkca-grid-3' : (($row4_cols === 2) ? 'dkca-grid-2' : '');
				?>
				<?php if ($row4_cols > 1) : ?>
				<div class="<?php echo esc_attr($grid_class); ?>">
				<?php endif; ?>
					<?php if ($plaque_enable === '1') : ?>
					<div class="dkca-field">
						<label for="dkca-plaque">پلاک<?php echo $plaque_required === '1' ? '*' : ''; ?></label>
						<input type="text" id="dkca-plaque" name="plaque" <?php echo $plaque_required === '1' ? 'required' : ''; ?> value="" />
					</div>
					<?php endif; ?>

					<?php if ($unit_enable === '1') : ?>
					<div class="dkca-field">
						<label for="dkca-unit">واحد<?php echo $unit_required === '1' ? '*' : ''; ?></label>
						<input type="text" id="dkca-unit" name="unit" <?php echo $unit_required === '1' ? 'required' : ''; ?> value="" />
					</div>
					<?php endif; ?>

					<div class="dkca-field">
						<label for="dkca-postcode">کد پستی<?php echo $postcode_required === '1' ? '*' : ''; ?></label>
						<input type="text" id="dkca-postcode" name="postcode" maxlength="10" <?php echo $postcode_required === '1' ? 'required' : ''; ?> value="" />
						<span class="dkca-subtext">کد پستی ده رقمی و بدون خط فاصله است<?php echo $postcode_required !== '1' ? ' (اختیاری)' : ''; ?>.</span>
					</div>
				<?php if ($row4_cols > 1) : ?>
				</div>
				<?php endif; ?>

				<!-- Row 5: Recipient Checkbox & Recipient Fields -->
				<div class="dkca-field-checkbox">
					<label class="dkca-checkbox-label">
						<input type="checkbox" id="dkca-other-recipient" name="other_recipient" />
						<span>بسته را خودم تحویل نمی‌گیرم!</span>
					</label>
				</div>

				<div id="dkca-recipient-fields" class="dkca-grid-2" style="display:none;">
					<div class="dkca-field">
						<label for="dkca-recipient-name">نام و نام خانوادگی تحویل‌گیرنده*</label>
						<input type="text" id="dkca-recipient-name" name="recipient_name" value="" />
					</div>
					<div class="dkca-field">
						<label for="dkca-recipient-mobile">شماره موبایل تحویل‌گیرنده*</label>
						<input type="text" id="dkca-recipient-mobile" name="recipient_mobile" maxlength="11" placeholder="۰۹..." value="" />
					</div>
				</div>

				<!-- Submit Button -->
				<button type="button" class="dkca-modal-submit" id="dkca-step2-submit" disabled>تایید و ادامه</button>
			</form>
		</div>

	</div>
</div>

<?php
$is_tapin_enabled = class_exists( 'PWS_Tapin' ) && method_exists( 'PWS_Tapin', 'is_enable' ) && PWS_Tapin::is_enable();
$tapin_cities_map = array();
if ( $is_tapin_enabled && method_exists( 'PWS_Tapin', 'zone' ) ) {
	$tapin_zone = PWS_Tapin::zone();
	if ( is_array( $tapin_zone ) ) {
		foreach ( $tapin_zone as $t_state_id => $t_state_data ) {
			if ( ! empty( $t_state_data['cities'] ) && is_array( $t_state_data['cities'] ) ) {
				$tapin_cities_map[ (string) $t_state_id ] = $t_state_data['cities'];
			}
		}
	}
}
?>
<!-- Iran Cities Data & Localized Data -->
<script type="text/javascript">
var dakhlCartData = {
	needsShipping: <?php echo ( function_exists('WC') && WC()->cart && WC()->cart->needs_shipping() ) ? 'true' : 'false'; ?>,
	checkoutUrl: '<?php echo esc_js( wc_get_checkout_url() ); ?>',
	cartUrl:     '<?php echo esc_js( wc_get_cart_url() ); ?>',
	walletUrl:   '<?php echo esc_js( wc_get_account_endpoint_url( 'wallet' ) ); ?>',
	ajaxUrl:     '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>',
	savedAddr:   <?php echo wp_json_encode( $saved_addr ); ?>,
	addressesList: <?php echo wp_json_encode( $addresses_list ); ?>,
	postcodeRequired: <?php echo $postcode_required === '1' ? 'true' : 'false'; ?>,
	nationalCodeEnable: <?php echo $national_code_enable === '1' ? 'true' : 'false'; ?>,
	nationalCodeRequired: <?php echo $national_code_required === '1' ? 'true' : 'false'; ?>,
	plaqueEnable: <?php echo $plaque_enable === '1' ? 'true' : 'false'; ?>,
	plaqueRequired: <?php echo $plaque_required === '1' ? 'true' : 'false'; ?>,
	unitEnable: <?php echo $unit_enable === '1' ? 'true' : 'false'; ?>,
	unitRequired: <?php echo $unit_required === '1' ? 'true' : 'false'; ?>,
	addressRequired: <?php echo $address_required === '1' ? 'true' : 'false'; ?>,
	nameRequired: <?php echo $name_required === '1' ? 'true' : 'false'; ?>,
	isTapin:     <?php echo $is_tapin_enabled ? 'true' : 'false'; ?>,
	tapinCities: <?php echo ! empty( $tapin_cities_map ) ? wp_json_encode( $tapin_cities_map ) : '{}'; ?>
};
</script>

<?php do_action( 'woocommerce_after_cart' ); ?>
