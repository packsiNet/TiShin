<?php
/**
 * My Addresses
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/my-address.php.
 */

defined( 'ABSPATH' ) || exit;

// Helper function
if ( ! function_exists( 'dakhl_fa_num_dashboard' ) ) {
    function dakhl_fa_num_dashboard( $num ) {
        $en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
        $fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
        return str_replace( $en, $fa, (string) $num );
    }
}

$user_id = get_current_user_id();
$addresses_list = get_user_meta( $user_id, 'dakhl_saved_addresses_list', true );
if ( ! is_array( $addresses_list ) ) {
    $addresses_list = array();
}

$active_index = 0;
if ( function_exists('WC') && WC()->session ) {
	$active_index = (int) WC()->session->get( 'dakhl_active_address_index', 0 );
}

global $woocommerce;
$iran_states = WC()->countries->get_states( 'IR' );
if ( empty( $iran_states ) ) {
    $iran_states = array();
}

$saved_addr = array();
if ( isset( $addresses_list[ $active_index ] ) ) {
    $saved_addr = $addresses_list[ $active_index ];
} elseif ( ! empty( $addresses_list ) ) {
    $saved_addr = $addresses_list[0];
}

$postcode_required      = \Dakhl\Core\Helper::get_option( 'checkout_postcode_required', '1' );
$national_code_enable   = \Dakhl\Core\Helper::get_option( 'checkout_national_code_enable', '1' );
$national_code_required = \Dakhl\Core\Helper::get_option( 'checkout_national_code_required', '1' );
$plaque_enable          = \Dakhl\Core\Helper::get_option( 'checkout_plaque_enable', '1' );
$plaque_required        = \Dakhl\Core\Helper::get_option( 'checkout_plaque_required', '1' );
$unit_enable            = \Dakhl\Core\Helper::get_option( 'checkout_unit_enable', '1' );
$unit_required          = \Dakhl\Core\Helper::get_option( 'checkout_unit_required', '0' );
$address_required       = \Dakhl\Core\Helper::get_option( 'checkout_address_required', '1' );
$name_required          = \Dakhl\Core\Helper::get_option( 'checkout_name_required', '1' );

?>

<style>
/* Dashboard Addresses Full-Width Container */
.dakhl-dashboard-addresses {
    width: 100%;
    background: #fff;
    padding: 32px 40px;
    border-radius: 20px;
    box-shadow: 0 4px 24px rgba(0,0,0,0.02);
}
.dakhl-dashboard-addresses-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 32px;
}
.dakhl-dashboard-addresses-title {
    font-size: 20px;
    font-weight: 800;
    color: #1a1a1a;
    margin: 0;
}
.dakhl-dashboard-addresses-subtitle {
    font-size: 13px;
    color: #666;
    margin-top: 8px;
}

/* Transform the Add button to fit the top header */
.dakhl-dashboard-addresses .dkcal-add-new-btn {
    width: auto;
    padding: 10px 20px;
    margin: 0;
    border: none;
    background: #f8fafc;
    color: #1a1a1a;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 700;
    transition: 0.2s;
    display: flex;
    align-items: center;
    gap: 8px;
}
.dakhl-dashboard-addresses .dkcal-add-new-btn:hover {
    background: #f1f5f9;
}
.dakhl-dashboard-addresses .dkcal-add-icon {
    display: flex;
    align-items: center;
}
.dakhl-dashboard-addresses .dkcal-add-icon svg {
    width: 18px;
    height: 18px;
}

/* Transform the Cards into Wide Rows (like Orders) */
.dakhl-dashboard-addresses .dkcal-saved-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.dakhl-dashboard-addresses .dkcal-addr-card {
    display: flex;
    flex-direction: row;
    align-items: center;
    justify-content: space-between;
    padding: 20px 24px;
    background: #f8fafc; /* Light blue/grey like orders */
    border-radius: 14px;
    border: 1px solid transparent !important;
    transition: 0.2s;
}
.dakhl-dashboard-addresses .dkcal-addr-card:hover {
    background: #f1f5f9;
}
.dakhl-dashboard-addresses .dkcal-addr-card-label {
    flex: 1;
    display: flex;
    align-items: center;
    margin: 0;
    cursor: default;
}
/* Hide the radio button in dashboard view since it's just a list */
.dakhl-dashboard-addresses .dkcp-gateway-radio {
    display: none; 
}
.dakhl-dashboard-addresses .dkcal-addr-info {
    margin-right: 0;
}
.dakhl-dashboard-addresses .dkcal-addr-text {
    font-size: 15px;
    font-weight: 600;
    color: #1a1a1a;
}
.dakhl-dashboard-addresses .dkcal-addr-footer {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    margin: 0;
    gap: 40px;
    min-width: 200px;
}
.dakhl-dashboard-addresses .dkcal-addr-recipient {
    font-size: 14px;
    color: #666;
    margin: 0;
}
/* Style Edit button like the 'View' button in orders */
.dakhl-dashboard-addresses .dkcal-addr-edit-btn {
    background: #fff;
    padding: 8px 20px;
    border-radius: 8px;
    font-size: 13px;
    color: #1a1a1a;
    box-shadow: 0 2px 5px rgba(0,0,0,0.03);
    border: 1px solid #eaeaea;
    transition: 0.2s;
}
.dakhl-dashboard-addresses .dkcal-addr-edit-btn:hover {
    background: #f9f9f9;
    text-decoration: none;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
}

@media (max-width: 768px) {
    .dakhl-dashboard-addresses .dkcal-addr-card {
        flex-direction: column;
        align-items: flex-start;
        gap: 16px;
    }
    .dakhl-dashboard-addresses .dkcal-addr-footer {
        width: 100%;
        justify-content: space-between;
        gap: 12px;
    }
    .dakhl-dashboard-addresses-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 16px;
    }
}
</style>

<div class="dakhl-dashboard-addresses">
    
    <!-- Custom Header -->
    <div class="dakhl-dashboard-addresses-header">
        <div>
            <h3 class="dakhl-dashboard-addresses-title">آدرس‌های من</h3>
            <div class="dakhl-dashboard-addresses-subtitle">لیست تمامی آدرس‌های ذخیره شده شما در فروشگاه</div>
        </div>
        <button type="button" class="dkcal-add-new-btn" id="dkcal-add-new-btn">
            <div class="dkcal-add-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
            </div>
            <span class="dkcal-add-text">افزودن آدرس جدید</span>
        </button>
    </div>

    <!-- Modal Container for JS functionality -->
    <div class="dkcal-list-container">
        <!-- Saved Addresses List -->
        <div class="dkcal-saved-list">
            <?php 
            if (!empty($addresses_list)) {
                foreach ($addresses_list as $index => $address) {
                    $is_active = ($index === $active_index);
                    $full_str = esc_html($address['full_address'] ?? '');
                    if (!empty($address['plaque'])) $full_str .= '، پلاک ' . esc_html(dakhl_fa_num_dashboard($address['plaque']));
                    if (!empty($address['unit'])) $full_str .= '، واحد ' . esc_html(dakhl_fa_num_dashboard($address['unit']));
                    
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
                            <div class="dkcal-addr-recipient">گیرنده: <?php echo esc_html($rec_name); ?></div>
                            <button type="button" class="dkcal-addr-edit-btn" data-index="<?php echo esc_attr($index); ?>" data-address="<?php echo $json_data; ?>">ویرایش</button>
                        </div>
                    </div>
                    <?php
                }
            } else {
                echo '<div style="text-align:center; padding: 40px; color:#999; font-size:14px; background:#f8fafc; border-radius:12px;">شما هنوز آدرسی ثبت نکرده‌اید.</div>';
            }
            ?>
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
<script type="text/javascript">
if (typeof dakhlCartData === 'undefined') {
	var dakhlCartData = {
		checkoutUrl: '<?php echo esc_js( wc_get_checkout_url() ); ?>',
		cartUrl:     '<?php echo esc_js( wc_get_cart_url() ); ?>',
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
} else {
	dakhlCartData.ajaxUrl = '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';
    dakhlCartData.savedAddr = <?php echo wp_json_encode( $saved_addr ); ?>;
    dakhlCartData.addressesList = <?php echo wp_json_encode( $addresses_list ); ?>;
    dakhlCartData.postcodeRequired = <?php echo $postcode_required === '1' ? 'true' : 'false'; ?>;
    dakhlCartData.nationalCodeEnable = <?php echo $national_code_enable === '1' ? 'true' : 'false'; ?>;
    dakhlCartData.nationalCodeRequired = <?php echo $national_code_required === '1' ? 'true' : 'false'; ?>;
    dakhlCartData.plaqueEnable = <?php echo $plaque_enable === '1' ? 'true' : 'false'; ?>;
    dakhlCartData.plaqueRequired = <?php echo $plaque_required === '1' ? 'true' : 'false'; ?>;
    dakhlCartData.unitEnable = <?php echo $unit_enable === '1' ? 'true' : 'false'; ?>;
    dakhlCartData.unitRequired = <?php echo $unit_required === '1' ? 'true' : 'false'; ?>;
    dakhlCartData.addressRequired = <?php echo $address_required === '1' ? 'true' : 'false'; ?>;
    dakhlCartData.nameRequired = <?php echo $name_required === '1' ? 'true' : 'false'; ?>;
    dakhlCartData.isTapin = <?php echo $is_tapin_enabled ? 'true' : 'false'; ?>;
    dakhlCartData.tapinCities = <?php echo ! empty( $tapin_cities_map ) ? wp_json_encode( $tapin_cities_map ) : '{}'; ?>;
}
</script>
