<?php
namespace LuxeCommerce;

defined( 'ABSPATH' ) || exit;

final class BrandSettings {
	private const PAGE = 'luxe-commerce-brand';

	public static function register( string $url ): void {
		add_action( 'admin_menu', static function () use ( $url ) {
			$page = add_options_page(
				__( 'Store identity', 'luxe-commerce-core' ),
				__( 'Store identity', 'luxe-commerce-core' ),
				'manage_options',
				self::PAGE,
				array( self::class, 'render' )
			);
			if ( $page ) {
				add_action( 'load-' . $page, static function () use ( $url ) {
					wp_enqueue_media();
					wp_enqueue_script( 'luxe-brand-media', $url . 'assets/brand-media.js', array( 'media-editor' ), '0.2.0', true );
				} );
			}
		} );

		add_action( 'admin_init', array( self::class, 'register_fields' ) );
	}

	public static function register_fields(): void {
		register_setting(
			self::PAGE,
			Brand::OPTION,
			array(
				'type'              => 'array',
				'default'           => Brand::defaults(),
				'sanitize_callback' => array( Brand::class, 'sanitize' ),
			)
		);
		add_settings_section( 'luxe_brand', __( 'Storefront presentation', 'luxe-commerce-core' ), '__return_null', self::PAGE );

		$fields = array(
			'name'             => __( 'Display name', 'luxe-commerce-core' ),
			'logo_id'          => __( 'Logo', 'luxe-commerce-core' ),
			'palette'          => __( 'Color palette', 'luxe-commerce-core' ),
			'announcement'     => __( 'Announcement', 'luxe-commerce-core' ),
			'announcement_url' => __( 'Announcement link', 'luxe-commerce-core' ),
			'footer_note'      => __( 'Footer note', 'luxe-commerce-core' ),
			'support_phone'    => __( 'تلفن عمومی پشتیبانی', 'luxe-commerce-core' ),
			'support_address'  => __( 'نشانی عمومی فروشگاه', 'luxe-commerce-core' ),
		);

		foreach ( $fields as $key => $label ) {
			add_settings_field(
				'luxe-' . $key,
				$label,
				array( self::class, 'render_field' ),
				self::PAGE,
				'luxe_brand',
				array( 'key' => $key, 'label_for' => 'luxe-' . $key )
			);
		}
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Store identity', 'luxe-commerce-core' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( self::PAGE );
				do_settings_sections( self::PAGE );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	public static function render_field( array $args ): void {
		$key   = $args['key'];
		$id    = $args['label_for'];
		$name  = Brand::OPTION . '[' . $key . ']';
		$value = Brand::get()[ $key ];

		if ( 'palette' === $key ) {
			$labels = array(
				'foundation' => __( 'Foundation', 'luxe-commerce-core' ),
				'classic'    => __( 'Classic Luxury', 'luxe-commerce-core' ),
				'modern'     => __( 'Modern Feminine', 'luxe-commerce-core' ),
				'dark'       => __( 'Dark Luxury', 'luxe-commerce-core' ),
			);
			?>
			<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>">
				<?php foreach ( $labels as $slug => $label ) : ?>
					<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $value, $slug ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php
		} elseif ( 'logo_id' === $key ) {
			$preview = $value ? wp_get_attachment_image_url( $value, 'thumbnail' ) : false;
			?>
			<div data-luxe-media>
				<p <?php echo $preview ? '' : 'hidden'; ?> data-luxe-preview>
					<img <?php if ( $preview ) : ?>src="<?php echo esc_url( $preview ); ?>"<?php endif; ?> alt="" width="120">
				</p>
				<input type="number" min="0" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>">
				<button type="button" class="button" data-luxe-select hidden
					data-title="<?php esc_attr_e( 'Choose a store logo', 'luxe-commerce-core' ); ?>"
					data-confirm="<?php esc_attr_e( 'Use this image', 'luxe-commerce-core' ); ?>">
					<?php esc_html_e( 'Choose image', 'luxe-commerce-core' ); ?>
				</button>
				<button type="button" class="button" data-luxe-remove hidden><?php esc_html_e( 'Clear image', 'luxe-commerce-core' ); ?></button>
			</div>
			<?php
		} elseif ( in_array( $key, array( 'footer_note', 'support_address' ), true ) ) {
			?>
			<textarea class="large-text" rows="3" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
			<?php
		} else {
			?>
			<input class="regular-text" type="<?php echo esc_attr( array( 'announcement_url' => 'url', 'support_phone' => 'tel' )[ $key ] ?? 'text' ); ?>" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
			<?php
		}
	}
}
