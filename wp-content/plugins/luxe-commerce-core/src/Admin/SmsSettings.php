<?php
namespace LuxeCommerce\Admin;

use LuxeCommerce\Integrations\Sms;

defined( 'ABSPATH' ) || exit;

final class SmsSettings {
	private const PAGE = 'luxe-sms';

	public static function register(): void {
		add_action( 'admin_menu', static function (): void {
			add_submenu_page( 'woocommerce', 'تنظیمات پیامک', 'تنظیمات پیامک', 'manage_options', self::PAGE, array( self::class, 'screen' ) );
		} );
		add_action( 'admin_init', static function (): void {
			register_setting( self::PAGE, Sms::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( Sms::class, 'sanitize' ), 'show_in_rest' => false ) );
		} );
	}

	public static function screen(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی مجاز نیست.', '', array( 'response' => 403 ) );
		}
		$settings = Sms::settings();
		?>
		<div class="wrap" dir="rtl">
			<h1>تنظیمات پیامک</h1>
			<p><?php echo Sms::ready() ? 'رابط ارسال پیکربندی شده است.' : 'رابط ارسال فعال نیست.'; ?></p>
			<form action="options.php" method="post">
				<?php settings_fields( self::PAGE ); ?>
				<p><label for="luxe-sms-mode">روش ارسال</label>
				<select name="luxe_sms_options[mode]" id="luxe-sms-mode">
					<option value="off" <?php selected( 'off', $settings['mode'] ); ?>>خاموش</option>
					<option value="adapter" <?php selected( 'adapter', $settings['mode'] ); ?>>رابط افزونه</option>
					<option value="webhook" <?php selected( 'webhook', $settings['mode'] ); ?>>وب‌هوک HTTPS</option>
				</select></p>
				<p><label for="luxe-sms-url">نشانی وب‌هوک</label>
				<input class="regular-text" id="luxe-sms-url" name="luxe_sms_options[url]" type="url" dir="ltr" value="<?php echo esc_attr( $settings['url'] ); ?>"></p>
				<p><label><input type="checkbox" name="luxe_sms_options[dedup]" value="1" <?php checked( 'webhook', $settings['mode'] ); ?>> وب‌هوک کلید یکتای ارسال را رعایت می‌کند.</label></p>
				<p>توکن را روی سرور با <code>LUXE_SMS_TOKEN</code> تعریف کنید. متغیرهای قابل استفاده <code>{order}</code> و برای تأیید شماره <code>{code}</code> هستند.</p>
				<table class="widefat"><thead><tr><th scope="col">رویداد</th><th scope="col">فعال</th><th scope="col">متن پیامک</th></tr></thead><tbody>
				<?php foreach ( Sms::templates() as $event => $text ) : ?>
					<tr><th scope="row"><label for="luxe-sms-template-<?php echo esc_attr( $event ); ?>"><bdi><?php echo esc_html( $event ); ?></bdi></label></th>
						<td><input aria-label="<?php echo esc_attr( $event ); ?>" type="checkbox" name="luxe_sms_options[events][<?php echo esc_attr( $event ); ?>]" value="1" <?php checked( ! empty( $settings['events'][ $event ] ) ); ?>></td>
						<td><input class="large-text" id="luxe-sms-template-<?php echo esc_attr( $event ); ?>" name="luxe_sms_options[templates][<?php echo esc_attr( $event ); ?>]" maxlength="300" value="<?php echo esc_attr( $settings['templates'][ $event ] ?? $text ); ?>"></td>
					</tr>
				<?php endforeach; ?>
				</tbody></table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
