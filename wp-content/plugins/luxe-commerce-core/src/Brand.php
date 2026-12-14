<?php
namespace LuxeCommerce;

defined( 'ABSPATH' ) || exit;

final class Brand {
	public const OPTION = 'luxe_commerce_brand';
	public const PALETTES = array( 'foundation', 'classic', 'modern', 'dark' );

	public static function defaults(): array {
		return array(
			'name'             => '',
			'logo_id'          => 0,
			'palette'          => 'foundation',
			'announcement'     => '',
			'announcement_url' => '',
			'footer_note'      => '',
			'support_phone'    => '',
			'support_address'  => '',
		);
	}

	/**
	 * Read a presentation snapshot. Omitted options inherit the current defaults.
	 */
	public static function get(): array {
		$defaults = self::defaults();
		$saved    = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			return $defaults;
		}

		foreach ( $defaults as $key => $default ) {
			if ( isset( $saved[ $key ] ) && gettype( $saved[ $key ] ) === gettype( $default ) ) {
				$defaults[ $key ] = $saved[ $key ];
			}
		}

		return $defaults;
	}

	public static function sanitize( $input ): array {
		if ( ! is_array( $input ) ) {
			return self::get();
		}

		$name         = self::text_value( $input, 'name' );
		$logo         = $input['logo_id'] ?? 0;
		$logo_id      = ( is_int( $logo ) || ( is_string( $logo ) && ctype_digit( $logo ) ) ) ? max( 0, (int) $logo ) : 0;
		$palette      = self::text_value( $input, 'palette' );
		$announcement = sanitize_text_field( self::text_value( $input, 'announcement' ) );

		return array(
			'name'             => sanitize_text_field( $name ),
			'logo_id'          => $logo_id && wp_attachment_is_image( $logo_id ) ? $logo_id : 0,
			'palette'          => in_array( $palette, self::PALETTES, true ) ? $palette : 'foundation',
			'announcement'     => $announcement,
			'announcement_url' => $announcement ? esc_url_raw( self::text_value( $input, 'announcement_url' ), array( 'http', 'https' ) ) : '',
			'footer_note'      => sanitize_textarea_field( self::text_value( $input, 'footer_note' ) ),
			'support_phone'    => sanitize_text_field( self::text_value( $input, 'support_phone' ) ),
			'support_address'  => sanitize_textarea_field( self::text_value( $input, 'support_address' ) ),
		);
	}

	private static function text_value( array $input, string $key ): string {
		return isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? $input[ $key ] : '';
	}
}
