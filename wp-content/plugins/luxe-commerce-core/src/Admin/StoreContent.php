<?php
namespace LuxeCommerce\Admin;

defined( 'ABSPATH' ) || exit;

final class StoreContent {
	private const TYPE = 'tishin_section_post';
	private const TARGET = '_tishin_section';
	private const URL = '_tishin_section_url';
	private const LABEL = '_tishin_section_link_label';

	private const ROKHSAR_AREAS = array(
		'header' => 'سربرگ',
		'home' => 'صفحهٔ اصلی',
		'shop' => 'فروشگاه و دسته‌های محصول',
		'product' => 'صفحهٔ محصول',
		'cart' => 'سبد خرید',
		'checkout' => 'تسویه‌حساب',
		'account' => 'حساب مشتری',
		'blog' => 'فهرست مقالات',
		'article' => 'صفحهٔ مقاله',
		'about' => 'دربارهٔ ما',
		'contact' => 'تماس با ما',
		'returns' => 'شرایط بازگشت',
		'tracking' => 'رهگیری مرسوله',
		'search' => 'نتایج جستجو',
		'missing' => 'صفحه پیدا نشد',
		'footer' => 'پاورقی',
	);

	public static function register(): void {
		add_action( 'init', static function (): void {
			register_post_type( self::TYPE, array(
				'label' => 'نوشته‌های بخش‌های رخسار',
				'public' => false,
				'show_ui' => false,
				'supports' => array( 'title', 'editor', 'thumbnail', 'revisions' ),
			) );
		} );
		add_action( 'tishin_rokhsar_section', array( self::class, 'print_area' ) );
		add_action( 'get_footer', array( self::class, 'page_area' ) );
		add_filter( 'elementor/widget/render_content', array( self::class, 'widget_content' ), 15, 2 );
		add_action( 'wp_enqueue_scripts', static function (): void {
			if ( 'rokhsar' === get_template() && (int) wp_count_posts( self::TYPE )->publish ) {
				wp_enqueue_style(
					'tishin-sections',
					plugin_dir_url( dirname( __DIR__, 2 ) . '/luxe-commerce-core.php' ) . 'assets/store-sections.css',
					array(),
					'1.0'
				);
			}
		} );
	}

	private static function collect_widgets( array $elements, int $document, string $prefix, array &$sections ): void {
		foreach ( $elements as $element ) {
			$name = $element['widgetType'] ?? '';
			$id   = sanitize_key( $element['id'] ?? '' );
			if ( '' !== $name && '' !== $id ) {
				$widget = \Elementor\Plugin::instance()->widgets_manager->get_widget_types( $name );
				if ( $widget ) {
					$key = 'widget-' . $document . '-' . $id;
					$title = $element['editor_settings']['title'] ?? $element['settings']['_title'] ?? $widget->get_title();
					$sections[ $key ] = $prefix . ' / ' . wp_strip_all_tags( $title );
				}
			}
			self::collect_widgets( $element['elements'] ?? array(), $document, $prefix, $sections );
		}
	}

	public static function sections(): array {
		if ( 'rokhsar' !== get_template() ) {
			return array();
		}
		$sections = self::ROKHSAR_AREAS;
		if ( ! class_exists( \Elementor\Plugin::class ) ) {
			return $sections;
		}
		$options = (array) get_option( 'dakhl_theme_options', array() );
		$docs = array( (int) get_option( 'page_on_front' ) => self::ROKHSAR_AREAS['home'] );
		foreach ( array(
			'elementor_header_id' => 'header',
			'elementor_footer_id' => 'footer',
			'elementor_shop_archive_id' => 'shop',
			'elementor_single_product_id' => 'product',
			'elementor_archive_id' => 'blog',
			'elementor_single_post_id' => 'article',
		) as $option => $area ) {
			if ( ! empty( $options[ $option ] ) ) {
				$docs[ absint( $options[ $option ] ) ] ??= self::ROKHSAR_AREAS[ $area ];
			}
		}
		$pages = get_posts( array(
			'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1,
			'meta_key' => '_elementor_edit_mode', 'meta_value' => 'builder',
		) );
		foreach ( $pages as $page ) {
			$docs[ $page->ID ] ??= get_the_title( $page );
		}
		foreach ( $docs as $id => $prefix ) {
			$elements = json_decode( (string) get_post_meta( $id, '_elementor_data', true ), true );
			if ( $elements && 'publish' === get_post_status( $id ) ) {
				self::collect_widgets( $elements, $id, $prefix, $sections );
			}
		}
		$repeated = array_count_values( $sections );
		$position = array();
		foreach ( $sections as &$label ) {
			if ( $repeated[ $label ] > 1 ) {
				$position[ $label ] = ( $position[ $label ] ?? 0 ) + 1;
				$label .= ' (' . number_format_i18n( $position[ $label ] ) . ')';
			}
		}
		unset( $label );
		return $sections;
	}

	public static function widget_content( string $content, \Elementor\Widget_Base $widget ): string {
		if ( 'rokhsar' !== get_template() ) {
			return $content;
		}
		$document = \Elementor\Plugin::instance()->documents->get_current();
		$id = $document ? $document->get_main_id() : get_queried_object_id();
		return $content . self::render( 'widget-' . $id . '-' . sanitize_key( $widget->get_id() ) );
	}

	public static function page_area(): void {
		if ( 'rokhsar' !== get_template() ) {
			return;
		}
		$area = match ( true ) {
			function_exists( 'is_checkout' ) && is_checkout() => 'checkout',
			function_exists( 'is_cart' ) && is_cart() => 'cart',
			function_exists( 'is_account_page' ) && is_account_page() => 'account',
			function_exists( 'is_product' ) && is_product() => 'product',
			function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) => 'shop',
			is_front_page() => 'home',
			is_home() || is_category() || is_tag() || is_author() || is_date() => 'blog',
			is_singular( 'post' ) => 'article',
			is_search() => 'search',
			is_404() => 'missing',
			default => '',
		};
		if ( $area ) {
			self::print_area( $area );
		}
	}

	public static function print_area( string $area ): void {
		if ( 'rokhsar' === get_template() && isset( self::ROKHSAR_AREAS[ $area ] ) ) {
			echo self::render( $area ); // The renderer escapes all fields.
		}
	}

	private static function render( string $section ): string {
		static $entries = null;
		static $rendered = array();
		if ( isset( $rendered[ $section ] ) ) {
			return '';
		}
		if ( null === $entries ) {
			$entries = array();
			foreach ( get_posts( array( 'post_type' => self::TYPE, 'post_status' => 'publish', 'numberposts' => -1 ) ) as $post ) {
				$key = get_post_meta( $post->ID, self::TARGET, true );
				if ( count( $entries[ $key ] ?? array() ) < 3 ) {
					$entries[ $key ][] = $post;
				}
			}
		}
		if ( empty( $entries[ $section ] ) ) {
			return '';
		}
		$rendered[ $section ] = true;
		ob_start();
		?>
		<div class="dakhl-container tishin-section-posts" data-store-section="<?php echo esc_attr( $section ); ?>">
			<?php foreach ( $entries[ $section ] as $post ) : ?>
				<article class="tishin-section-post">
					<?php
					$image = get_post_thumbnail_id( $post );
					if ( $image ) {
						$alt = get_post_meta( $image, '_wp_attachment_image_alt', true ) ?: get_the_title( $post );
						echo wp_get_attachment_image( $image, 'large', false, array( 'loading' => 'lazy', 'alt' => $alt ) );
					}
					?>
					<div>
						<h2><?php echo esc_html( get_the_title( $post ) ); ?></h2>
						<?php echo wp_kses_post( wpautop( $post->post_content ) ); ?>
						<?php
						$url = get_post_meta( $post->ID, self::URL, true );
						if ( $url ) :
							?>
							<a class="dakhl-btn dakhl-btn-primary" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( get_post_meta( $post->ID, self::LABEL, true ) ?: 'مشاهده' ); ?></a>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function screen( string $view, int $id, string $section, bool $submit ): void {
		$is_section = 'sections' === $view;
		$type = $is_section ? self::TYPE : 'post';
		$sections = $is_section ? self::sections() : array();
		$item = $id ? get_post( $id ) : null;
		if ( $id && ( ! $item || $type !== $item->post_type || ! in_array( $item->post_status, array( 'draft', 'publish' ), true ) ) ) {
			status_header( 404 );
			StorePortal::notice( 'نوشته پیدا نشد.', true );
			return;
		}
		$target = $item && $is_section ? get_post_meta( $id, self::TARGET, true ) : $section;
		if ( $submit ) {
			$error = self::save( $view, $id, $type, $sections );
			StorePortal::notice( $error->get_error_message(), true );
		}
		if ( '1' === StorePortal::input( 'saved', $_GET ) ) {
			StorePortal::notice( 'نوشته ذخیره شد.' );
		}
		if ( $is_section && ! $sections ) {
			StorePortal::notice( 'برای انتشار در بخش‌ها، قالب رخسار را فعال کنید.', true );
			return;
		}
		if ( $id || $section || ! $is_section || isset( $_GET['new'] ) ) {
			printf( '<h2>%s</h2>', $id ? 'ویرایش نوشته' : 'نوشتهٔ تازه' );
			StorePortal::form( $view, $id, $section );
			if ( $is_section ) {
				echo '<label>بخش مقصد<select name="target" required><option value="">انتخاب بخش</option>';
				foreach ( $sections as $key => $label ) {
					printf( '<option value="%s"%s>%s</option>', esc_attr( $key ), selected( $submit ? StorePortal::input( 'target', $_POST ) : $target, $key, false ), esc_html( $label ) );
				}
				echo '</select></label>';
			}
			?>
			<label>عنوان<input name="title" required maxlength="200" value="<?php echo esc_attr( $submit ? StorePortal::input( 'title', $_POST ) : ( $item->post_title ?? '' ) ); ?>"></label>
			<label>متن نوشته<textarea name="content" rows="7"><?php echo esc_textarea( $submit ? StorePortal::input( 'content', $_POST ) : ( $item->post_content ?? '' ) ); ?></textarea></label>
			<?php if ( $id && has_post_thumbnail( $id ) ) : ?>
				<?php echo get_the_post_thumbnail( $id, 'thumbnail', array( 'class' => 'store-thumb' ) ); ?>
				<label class="store-check"><input type="checkbox" name="remove_image" value="1"> برداشتن تصویر از نوشته</label>
			<?php endif; ?>
			<label>تصویر نوشته<input name="image" type="file" accept="image/jpeg,image/png,image/webp,image/avif"></label>
			<?php if ( $is_section ) : ?>
				<div class="store-fields">
					<label>پیوند دکمه<input name="link" value="<?php echo esc_attr( $submit ? StorePortal::input( 'link', $_POST ) : get_post_meta( $id, self::URL, true ) ); ?>" placeholder="/shop/"></label>
					<label>متن دکمه<input name="link_label" value="<?php echo esc_attr( $submit ? StorePortal::input( 'link_label', $_POST ) : get_post_meta( $id, self::LABEL, true ) ); ?>"></label>
				</div>
			<?php endif; ?>
			<div class="store-tools">
				<button type="submit" name="status" value="publish">انتشار</button>
				<button type="submit" name="status" value="draft" class="store-secondary">ذخیرهٔ پیش‌نویس</button>
				<?php if ( $item && ! $is_section && 'publish' === $item->post_status ) : ?>
					<a href="<?php echo esc_url( get_permalink( $id ) ); ?>">مشاهدهٔ نوشته</a>
				<?php endif; ?>
			</div>
			</form>
			<?php
		}
		if ( $is_section ) {
			echo '<h2>بخش‌های فعال قالب</h2><div class="store-section-grid">';
			foreach ( $sections as $key => $label ) {
				printf( '<a class="store-section-link" href="%s"%s><span>%s</span><small>ارسال نوشته</small></a>',
					esc_url( StorePortal::url( $view, array( 'section' => $key ) ) ),
					( $section === $key ) ? ' aria-current="true"' : '',
					esc_html( $label )
				);
			}
			echo '</div>';
		}
		self::list_posts( $view, $type, $section, $sections );
	}

	private static function save( string $view, int $id, string $type, array $sections ): \WP_Error {
		$title = sanitize_text_field( StorePortal::input( 'title', $_POST ) );
		$body = wp_kses_post( StorePortal::input( 'content', $_POST ) );
		$target = sanitize_key( StorePortal::input( 'target', $_POST ) );
		$status = StorePortal::input( 'status', $_POST );
		if ( '' === $title || ! in_array( $status, array( 'publish', 'draft' ), true ) || ( self::TYPE === $type && ! isset( $sections[ $target ] ) ) ) {
			return new \WP_Error( 'tishin_content', 'عنوان، وضعیت و بخش مقصد را وارد کنید.' );
		}

		$image = StorePortal::image_upload( 'image', $id );
		if ( is_wp_error( $image ) ) {
			return $image;
		}
		$data = array( 'ID' => $id, 'post_type' => $type, 'post_title' => $title, 'post_content' => $body, 'post_status' => $status );
		if ( self::TYPE === $type ) {
			$data['meta_input'] = array(
				self::TARGET => $target,
				self::URL    => esc_url_raw( StorePortal::input( 'link', $_POST ), array( 'http', 'https' ) ),
				self::LABEL  => sanitize_text_field( StorePortal::input( 'link_label', $_POST ) ),
			);
		}
		$result = wp_insert_post( wp_slash( $data ), true );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( $image ) {
			set_post_thumbnail( $result, $image );
		} elseif ( ! empty( $_POST['remove_image'] ) ) {
			delete_post_thumbnail( $result );
		}
		if ( class_exists( \Dakhl\Core\PageCache::class ) ) {
			\Dakhl\Core\PageCache::purge_all();
		}
		$args = array_filter( array( 'id' => $result, 'section' => $target, 'saved' => 1 ) );
		StorePortal::redirect( StorePortal::url( $view, $args ) );
	}

	private static function list_posts( string $view, string $type, string $section, array $sections ): void {
		$page = max( 1, absint( StorePortal::input( 'pg', $_GET ) ) );
		$args = array( 'post_type' => $type, 'post_status' => array( 'publish', 'draft' ), 'posts_per_page' => 20, 'paged' => $page );
		if ( $section ) {
			$args += array( 'meta_key' => self::TARGET, 'meta_value' => $section );
		}
		$query = new \WP_Query( $args );
		echo '<h2>نوشته‌های ثبت‌شده</h2>';
		if ( ! $query->posts ) {
			echo '<p>نوشته‌ای در این بخش ثبت نشده است.</p>';
			return;
		}
		echo '<ul class="store-list">';
		foreach ( $query->posts as $item ) {
			$key = get_post_meta( $item->ID, self::TARGET, true );
			printf( '<li><a href="%s">%s</a><span>%s</span><span>%s</span></li>',
				esc_url( StorePortal::url( $view, array_filter( array( 'id' => $item->ID, 'section' => $key ) ) ) ),
				esc_html( get_the_title( $item ) ),
				esc_html( $sections[ $key ] ?? '' ),
				'publish' === $item->post_status ? 'منتشرشده' : 'پیش‌نویس'
			);
		}
		echo '</ul>';
		StorePortal::pages( $view, $page, $query->max_num_pages, array_filter( array( 'section' => $section ) ) );
	}
}
