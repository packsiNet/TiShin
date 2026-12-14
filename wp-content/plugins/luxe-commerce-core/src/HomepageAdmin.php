<?php
namespace LuxeCommerce;

defined( 'ABSPATH' ) || exit;

final class HomepageAdmin {
	private const PAGE = 'luxe-editorial-homepage';

	public static function register( string $url ): void {
		add_action( 'admin_menu', static function () {
			add_submenu_page(
				'edit.php?post_type=' . Homepage::CAMPAIGN,
				__( 'Homepage layout', 'luxe-commerce-core' ),
				__( 'Homepage layout', 'luxe-commerce-core' ),
				'manage_options',
				self::PAGE,
				array( self::class, 'layout' )
			);
		} );

		add_action( 'admin_init', static function () {
			register_setting( self::PAGE, Homepage::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( Homepage::class, 'sanitize_settings' ) ) );
		} );

		add_action( 'add_meta_boxes_' . Homepage::CAMPAIGN, static function () {
			add_meta_box( 'luxe-campaign-layout', __( 'Campaign settings', 'luxe-commerce-core' ), array( self::class, 'campaign_fields' ), Homepage::CAMPAIGN, 'normal', 'high' );
		} );

		add_action( 'save_post_' . Homepage::CAMPAIGN, array( self::class, 'save_campaign' ), 10, 2 );

		add_filter( 'manage_' . Homepage::CAMPAIGN . '_posts_columns', static function ( array $columns ): array {
			return $columns + array( 'luxe_campaign_preview' => __( 'Artwork and schedule', 'luxe-commerce-core' ) );
		} );
		add_action( 'manage_' . Homepage::CAMPAIGN . '_posts_custom_column', static function ( string $column, int $id ): void {
			if ( 'luxe_campaign_preview' !== $column ) {
				return;
			}
			$data = Homepage::campaign( $id );
			$start = Homepage::to_timestamp( $data['start'], 0 );
			$end = Homepage::to_timestamp( $data['end'], PHP_INT_MAX );
			$now = time();
			$label = match ( true ) {
				'publish' !== get_post_status( $id ) => __( 'Unpublished', 'luxe-commerce-core' ),
				null === $start || null === $end || $start >= $end => __( 'Invalid schedule', 'luxe-commerce-core' ),
				$start > $now => __( 'Upcoming', 'luxe-commerce-core' ),
				$end <= $now => __( 'Ended', 'luxe-commerce-core' ),
				default => __( 'Within schedule', 'luxe-commerce-core' ),
			};
			echo wp_get_attachment_image( $data['image_id'] ?: $data['mobile_id'], array( 64, 64 ), false, array( 'alt' => '', 'loading' => 'lazy' ) );
			printf( '<p>%s · %s</p><small>%s</small>', esc_html( Homepage::placements()[ $data['placement'] ] ?? '' ), esc_html( $label ), esc_html( implode( ' — ', array_filter( array( $data['start'], $data['end'] ) ) ) ) );
		}, 10, 2 );

		add_action( 'admin_enqueue_scripts', static function () use ( $url ) {
			$screen = get_current_screen();
			if ( $screen && Homepage::CAMPAIGN === $screen->post_type && 'post' === $screen->base ) {
				wp_enqueue_media();
				wp_enqueue_script( 'luxe-campaign-media', $url . 'assets/campaign-media.js', array( 'media-editor' ), '0.4.0', true );
			}
		} );
	}

	public static function save_campaign( int $id, \WP_Post $post ): void {
		if (
			! isset( $_POST['luxe_campaign_nonce'], $_POST['luxe_campaign'] )
			|| ! is_string( $_POST['luxe_campaign_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['luxe_campaign_nonce'] ) ), 'luxe_campaign' )
			|| ! current_user_can( 'edit_post', $id )
			|| wp_is_post_autosave( $id )
			|| wp_is_post_revision( $id )
			|| ! is_array( $_POST['luxe_campaign'] )
		) {
			return;
		}
		Homepage::save_campaign( $post->ID, wp_unslash( $_POST['luxe_campaign'] ) );
	}

	public static function layout(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$options = Homepage::settings();
		$fields = array(
			'categories'      => __( 'Category IDs in display order', 'luxe-commerce-core' ),
			'highlights'      => __( 'Highlighted product IDs', 'luxe-commerce-core' ),
			'social_images'   => __( 'Social gallery image IDs', 'luxe-commerce-core' ),
			'social_url'      => __( 'Social profile URL', 'luxe-commerce-core' ),
			'newsletter_url'  => __( 'Hosted newsletter signup URL', 'luxe-commerce-core' ),
			'newsletter_text' => __( 'Newsletter description', 'luxe-commerce-core' ),
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Homepage layout', 'luxe-commerce-core' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( self::PAGE ); ?>
				<p><label><input type="checkbox" name="<?php echo esc_attr( Homepage::OPTION ); ?>[enabled]" value="1" <?php checked( $options['enabled'] ); ?>> <?php esc_html_e( 'Enable the editorial homepage', 'luxe-commerce-core' ); ?></label></p>
				<p class="description"><?php esc_html_e( 'Separate IDs with commas. Leave optional fields blank to hide or use the documented automatic content.', 'luxe-commerce-core' ); ?></p>
				<table class="form-table" role="presentation">
					<?php foreach ( $fields as $key => $label ) : ?>
						<tr><th scope="row"><label for="luxe-home-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td>
								<?php if ( 'newsletter_text' === $key ) : ?>
									<textarea class="large-text" rows="3" id="luxe-home-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( Homepage::OPTION . '[' . $key . ']' ); ?>"><?php echo esc_textarea( $options[ $key ] ); ?></textarea>
								<?php else : ?>
									<input class="regular-text" dir="ltr" type="<?php echo str_ends_with( $key, '_url' ) ? 'url' : 'text'; ?>" id="luxe-home-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( Homepage::OPTION . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( is_array( $options[ $key ] ) ? implode( ', ', $options[ $key ] ) : $options[ $key ] ); ?>">
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	public static function campaign_fields( \WP_Post $post ): void {
		$data = Homepage::campaign( $post->ID );
		$fields = array(
			'kicker'      => __( 'Campaign label', 'luxe-commerce-core' ),
			'description' => __( 'Description', 'luxe-commerce-core' ),
			'cta_label'   => __( 'Link label', 'luxe-commerce-core' ),
			'featured_ids' => __( 'Featured product IDs (comma-separated, up to 8)', 'luxe-commerce-core' ),
			'cta_url'     => __( 'Link URL', 'luxe-commerce-core' ),
			'start'       => __( 'Start date and time', 'luxe-commerce-core' ),
			'end'         => __( 'End date and time', 'luxe-commerce-core' ),
		);
		$media = array(
			'image_id'  => __( 'تصویر بنر', 'luxe-commerce-core' ),
			'mobile_id' => __( 'تصویر مخصوص موبایل (اختیاری)', 'luxe-commerce-core' ),
		);

		wp_nonce_field( 'luxe_campaign', 'luxe_campaign_nonce' );
		?>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><label for="luxe-campaign-placement"><?php esc_html_e( 'Placement', 'luxe-commerce-core' ); ?></label></th><td>
				<select id="luxe-campaign-placement" name="luxe_campaign[placement]">
					<?php foreach ( Homepage::placements() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $data['placement'], $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</td></tr>

			<?php foreach ( $fields as $key => $label ) : ?>
				<tr><th scope="row"><label for="luxe-campaign-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td>
				<?php if ( 'description' === $key ) : ?>
					<textarea class="large-text" rows="3" id="luxe-campaign-<?php echo esc_attr( $key ); ?>" name="luxe_campaign[<?php echo esc_attr( $key ); ?>]"><?php echo esc_textarea( $data[ $key ] ); ?></textarea>
				<?php else : ?>
					<?php $type = in_array( $key, array( 'start', 'end' ), true ) ? 'datetime-local' : ( 'cta_url' === $key ? 'url' : 'text' ); ?>
					<input class="regular-text" id="luxe-campaign-<?php echo esc_attr( $key ); ?>" type="<?php echo esc_attr( $type ); ?>" name="luxe_campaign[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( is_array( $data[ $key ] ) ? implode( ', ', $data[ $key ] ) : $data[ $key ] ); ?>">
				<?php endif; ?>
				</td></tr>
			<?php endforeach; ?>

			<?php if ( taxonomy_exists( 'product_tag' ) ) : ?>
				<tr><th scope="row"><label for="luxe-campaign-collection"><?php esc_html_e( 'Featured collection', 'luxe-commerce-core' ); ?></label></th><td>
					<?php wp_dropdown_categories( array( 'taxonomy' => 'product_tag', 'hide_empty' => false, 'name' => 'luxe_campaign[collection]', 'id' => 'luxe-campaign-collection', 'selected' => $data['collection'], 'show_option_none' => __( 'None', 'luxe-commerce-core' ), 'option_none_value' => 0 ) ); ?>
					<p class="description"><?php esc_html_e( 'Use the Feature placement to override homepage highlights. Product IDs take priority over the collection tag.', 'luxe-commerce-core' ); ?></p>
				</td></tr>
			<?php endif; ?>
			<?php foreach ( $media as $key => $label ) : ?>
				<?php $preview = wp_get_attachment_image_url( $data[ $key ], 'medium' ); ?>
				<tr><th scope="row"><label for="luxe-campaign-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td data-luxe-campaign-media="image">
					<div data-media-preview <?php echo $preview ? '' : 'hidden'; ?>>
						<img alt="" style="max-width: min(100%, 280px); max-height: 160px;" <?php if ( $preview ) : ?>src="<?php echo esc_url( $preview ); ?>"<?php endif; ?>>
					</div>
					<input class="small-text" min="0" type="number" id="luxe-campaign-<?php echo esc_attr( $key ); ?>" name="luxe_campaign[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( (string) $data[ $key ] ); ?>">
					<button type="button" class="button" data-select-media hidden><?php esc_html_e( 'بارگذاری یا انتخاب تصویر', 'luxe-commerce-core' ); ?></button>
					<button type="button" class="button-link-delete" data-clear-media hidden><?php esc_html_e( 'حذف از بنر', 'luxe-commerce-core' ); ?></button>
					<span data-media-name aria-live="polite"><?php echo $data[ $key ] ? esc_html( get_the_title( $data[ $key ] ) ) : ''; ?></span>
				</td></tr>
			<?php endforeach; ?>
		</table>
		<p class="description"><?php esc_html_e( 'برای هر بنر یک کمپین منتشر کنید و تصویر آن را از کتابخانهٔ رسانه بارگذاری یا انتخاب کنید. بنرهای هر اسلایدر به ترتیب عدد «ترتیب» نمایش داده می‌شوند. تصویر موبایل اختیاری است. زمان‌بندی بر اساس ساعت سایت است.', 'luxe-commerce-core' ); ?></p>
		<?php
		$start = Homepage::to_timestamp( $data['start'], 0 );
		$end   = Homepage::to_timestamp( $data['end'], PHP_INT_MAX );
		if ( null === $start || null === $end || $end <= $start ) :
			?>
			<p role="alert"><?php esc_html_e( 'This campaign is hidden until its schedule is valid.', 'luxe-commerce-core' ); ?></p>
			<?php
		endif;
	}
}
