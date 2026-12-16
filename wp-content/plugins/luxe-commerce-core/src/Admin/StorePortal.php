<?php
namespace LuxeCommerce\Admin;

use LuxeCommerce\Infrastructure\SiteDomains;

defined( 'ABSPATH' ) || exit;

final class StorePortal {
	public const ROLE = 'tishin_store_admin';
	public const CAPABILITY = 'tishin_manage_store';
	public const PATH = 'store-admin';

	private const VIEWS = array(
		''           => 'نمای کلی',
		'sections'   => 'بخش‌های رخسار',
		'articles'   => 'نوشته‌ها',
		'products'   => 'محصولات',
		'categories' => 'دسته‌بندی‌ها',
		'product-options' => 'سایزها و رنگ‌ها',
		'orders'     => 'سفارش‌ها',
		'coupons'    => 'کدهای تخفیف',
		'customers'  => 'مشتریان',
		'support'    => 'پشتیبانی',
		'reviews'    => 'دیدگاه‌ها',
		'settings'   => 'تنظیمات فروشگاه',
	);

	public static function register(): void {
		add_action( 'init', array( self::class, 'register_role' ) );
		add_action( 'template_redirect', array( self::class, 'route' ), -20 );
		add_action( 'admin_init', array( self::class, 'restrict_wordpress' ), 0 );
		add_filter( 'show_admin_bar', static fn ( bool $show ): bool => $show && self::is_owner() );
		add_filter( 'login_redirect', static function ( string $url, string $requested, $user ): string {
			return $user instanceof \WP_User && ! self::is_owner( $user ) && self::can_manage( $user ) ? self::url() : $url;
		}, 100, 3 );
		StoreContent::register();
	}

	public static function register_role(): void {
		if ( ! get_role( self::ROLE ) ) {
			add_role( self::ROLE, 'مدیر فروشگاه تی‌شین', array( 'read' => true, 'upload_files' => true, self::CAPABILITY => true ) );
		}
	}

	public static function is_owner( ?\WP_User $user = null ): bool {
		$user ??= wp_get_current_user();
		return user_can( $user, 'manage_options' ) && user_can( $user, 'promote_users' );
	}

	public static function can_manage( ?\WP_User $user = null ): bool {
		$user ??= wp_get_current_user();
		return self::is_owner( $user ) || user_can( $user, self::CAPABILITY ) || user_can( $user, 'manage_woocommerce' );
	}

	public static function restrict_wordpress(): void {
		if ( wp_doing_ajax() || wp_doing_cron() || ! is_user_logged_in() || self::is_owner() ) {
			return;
		}
		if ( self::can_manage() && in_array( $_SERVER['REQUEST_METHOD'] ?? 'GET', array( 'GET', 'HEAD' ), true ) ) {
			self::redirect( self::url(), 302 );
		}
		wp_die( 'مدیریت اصلی وردپرس برای مالک فروشگاه است.', 'دسترسی محدود', array( 'response' => 403 ) );
	}

	public static function url( string $view = '', array $args = array() ): string {
		$url = SiteDomains::store_url( '/' . self::PATH . '/' . ( '' === $view ? '' : $view . '/' ) );
		return $args ? add_query_arg( $args, $url ) : $url;
	}

	public static function redirect( string $url, int $status = 303 ): never {
		wp_safe_redirect( $url, $status, 'TiShin' );
		exit;
	}

	public static function input( string $key, array $source = array() ): string {
		$value = $source[ $key ] ?? '';
		return is_string( $value ) ? wp_unslash( $value ) : '';
	}

	public static function route(): void {
		$path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ), PHP_URL_PATH );
		$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( '/' !== $base && str_starts_with( $path, $base ) ) {
			$path = '/' . substr( $path, strlen( $base ) );
		}
		if ( ! preg_match( '~^/' . self::PATH . '(?:/([a-z-]+))?/?$~D', $path, $matches ) ) {
			return;
		}

		$view = $matches[1] ?? '';
		$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
		$post = 'POST' === $method;
		nocache_headers();
		send_frame_options_header();
		header( 'X-Robots-Tag: noindex, nofollow' );

		if ( ! isset( self::VIEWS[ $view ] ) || ! in_array( $method, array( 'GET', 'HEAD', 'POST' ), true ) ) {
			self::message( 'این صفحه در مدیریت فروشگاه وجود ندارد.', 404 );
		}
		status_header( 200 );
		if ( ! SiteDomains::is_store_host() ) {
			if ( $post ) {
				self::message( 'فرم را از نشانی مدیریت فروشگاه باز کنید.', 403 );
			}
			self::redirect( self::url( $view, array_intersect_key( $_GET, array_flip( array( 'id', 'section', 'q', 'pg' ) ) ) ), 302 );
		}
		if ( ! is_user_logged_in() ) {
			self::login( $view, $post );
		}
		if ( ! self::can_manage() ) {
			self::message( 'این حساب دسترسی مدیریت فروشگاه ندارد.', 403 );
		}

		$id = absint( self::input( 'id', $_GET ) );
		$section = sanitize_key( self::input( 'section', $_GET ) );
		if ( $post ) {
			check_admin_referer( 'tishin-store-' . $view . '-' . $id . '-' . $section );
			if ( '' === $view && 'logout' === self::input( 'action', $_POST ) ) {
				wp_logout();
				self::redirect( self::url() );
			}
		}

		ob_start();
		if ( in_array( $view, array( 'sections', 'articles' ), true ) ) {
			StoreContent::screen( $view, $id, $section, $post );
		} else {
			StoreOperations::screen( $view, $id, $post );
		}
		$body = ob_get_clean();
		self::layout( self::VIEWS[ $view ], $body, $view );
	}

	private static function login( string $view, bool $post ): never {
		$cookie = 'tishin_store_login';
		$token  = self::input( $cookie, $_COOKIE );
		$error  = '';
		if ( $post ) {
			$submitted = self::input( 'login_token', $_POST );
			if ( ! preg_match( '/^[a-zA-Z0-9]{48}$/D', $token ) || ! hash_equals( $token, $submitted ) ) {
				self::message( 'برای ورود، صفحه را دوباره باز کنید.', 403 );
			}
			$require_staff = static function ( $user ) {
				return $user instanceof \WP_User && ! self::can_manage( $user )
					? new \WP_Error( 'tishin_store_login', 'این حساب دسترسی مدیریت فروشگاه ندارد.' ) : $user;
			};
			add_filter( 'authenticate', $require_staff, PHP_INT_MAX );
			try {
				$user = wp_signon( array(
					'user_login'    => sanitize_text_field( self::input( 'username', $_POST ) ),
					'user_password' => self::input( 'password', $_POST ),
					'remember'      => ! empty( $_POST['remember'] ),
				), is_ssl() );
			} finally {
				remove_filter( 'authenticate', $require_staff, PHP_INT_MAX );
			}
			if ( ! is_wp_error( $user ) ) {
				setcookie( $cookie, '', self::cookie_options( time() - HOUR_IN_SECONDS ) );
				self::redirect( self::url( $view ) );
			}
			$error = 'ورود انجام نشد. نام کاربری، گذرواژه و دسترسی حساب را بررسی کنید.';
		}
		$token = wp_generate_password( 48, false );
		setcookie( $cookie, $token, self::cookie_options( time() + 15 * MINUTE_IN_SECONDS ) );
		ob_start();
		if ( $error ) {
			self::notice( $error, true );
		}
		?>
		<form method="post" class="store-form" action="<?php echo esc_url( self::url( $view ) ); ?>">
			<input type="hidden" name="login_token" value="<?php echo esc_attr( $token ); ?>">
			<label>نام کاربری یا ایمیل<input name="username" autocomplete="username" required></label>
			<label>گذرواژه<input type="password" name="password" autocomplete="current-password" required></label>
			<label class="store-check"><input type="checkbox" name="remember" value="1"> مرا به خاطر بسپار</label>
			<button type="submit">ورود به مدیریت فروشگاه</button>
			<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>">بازیابی گذرواژه</a>
		</form>
		<?php
		self::layout( 'ورود مدیر فروشگاه', ob_get_clean() );
	}

	private static function cookie_options( int $expires ): array {
		return array( 'expires' => $expires, 'path' => (string) wp_parse_url( self::url(), PHP_URL_PATH ), 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Strict' );
	}

	private static function message( string $text, int $status ): never {
		status_header( $status );
		self::layout( 'مدیریت فروشگاه', '<p>' . esc_html( $text ) . '</p>' );
	}

	public static function notice( string $text, bool $error = false ): void {
		printf( '<p class="store-notice%s" role="%s">%s</p>', $error ? ' error' : '', $error ? 'alert' : 'status', esc_html( $text ) );
	}

	public static function form( string $view, int $id = 0, string $section = '' ): void {
		$args = array_filter( array( 'id' => $id, 'section' => $section ) );
		printf( '<form class="store-form store-card" method="post" enctype="multipart/form-data" action="%s">', esc_url( self::url( $view, $args ) ) );
		wp_nonce_field( 'tishin-store-' . $view . '-' . $id . '-' . $section );
	}

	public static function pages( string $view, int $page, int $total, array $args = array() ): void {
		if ( $total < 2 ) {
			return;
		}
		echo '<nav class="store-tools" aria-label="صفحه‌بندی">';
		if ( $page > 1 ) {
			printf( '<a href="%s">صفحه قبل</a>', esc_url( self::url( $view, $args + array( 'pg' => $page - 1 ) ) ) );
		}
		printf( '<span>%s از %s</span>', esc_html( number_format_i18n( $page ) ), esc_html( number_format_i18n( $total ) ) );
		if ( $page < $total ) {
			printf( '<a href="%s">صفحه بعد</a>', esc_url( self::url( $view, $args + array( 'pg' => $page + 1 ) ) ) );
		}
		echo '</nav>';
	}

	public static function image_upload( string $key, int $parent = 0 ): int|\WP_Error {
		if ( empty( $_FILES[ $key ]['name'] ) ) {
			return 0;
		}
		if ( ! current_user_can( 'upload_files' ) || ! is_string( $_FILES[ $key ]['name'] ) ) {
			return new \WP_Error( 'tishin_image', 'اجازهٔ بارگذاری تصویر ندارید.' );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		return media_handle_upload( $key, $parent, array(), array(
			'test_form' => false,
			'mimes' => array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'avif' => 'image/avif' ),
		) );
	}

	private static function layout( string $title, string $body, ?string $view = null ): never {
		$assets = plugin_dir_url( dirname( __DIR__, 2 ) . '/luxe-commerce-core.php' ) . 'assets/';
		$font_path = 'assets/fonts/vazirmatn/webfonts/Vazirmatn[wght].woff2';
		$font = get_theme_file_uri( $font_path );
		?>
		<!doctype html>
		<html lang="fa" dir="rtl">
		<head>
			<meta charset="utf-8">
			<meta name="viewport" content="width=device-width, initial-scale=1">
			<title><?php echo esc_html( $title . ' · ' . get_bloginfo( 'name' ) ); ?></title>
			<link rel="stylesheet" href="<?php echo esc_url( add_query_arg( 'ver', filemtime( dirname( __DIR__, 2 ) . '/assets/store-portal.css' ), $assets . 'store-portal.css' ) ); ?>">
			<?php if ( is_file( get_theme_file_path( $font_path ) ) ) : ?>
				<style>@font-face{font-family:Vazirmatn;src:url('<?php echo esc_url( $font ); ?>') format('woff2');font-weight:100 900;font-display:swap}</style>
			<?php endif; ?>
		</head>
		<body class="<?php echo null === $view ? 'store-login' : 'store-app'; ?>">
		<?php if ( null !== $view ) : ?>
			<a class="store-skip" href="#store-main">رفتن به محتوا</a>
			<aside class="store-sidebar">
				<a class="store-brand" href="<?php echo esc_url( self::url() ); ?>"><b aria-hidden="true">ت</b><span><?php echo esc_html( get_bloginfo( 'name' ) ); ?><small>مدیریت فروشگاه</small></span></a>
				<nav aria-label="بخش‌های مدیریت">
					<?php foreach ( self::VIEWS as $key => $label ) : ?>
						<a href="<?php echo esc_url( self::url( $key ) ); ?>"<?php echo $key === $view ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</nav>
			</aside>
		<?php endif; ?>
		<main id="store-main">
			<?php if ( null !== $view ) : ?>
				<header class="store-top">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>">مشاهدهٔ فروشگاه</a>
					<?php if ( self::is_owner() ) : ?><a href="<?php echo esc_url( admin_url() ); ?>">وردپرس مالک</a><?php endif; ?>
					<form method="post" action="<?php echo esc_url( self::url() ); ?>">
						<?php wp_nonce_field( 'tishin-store--0-' ); ?>
						<button class="store-plain" name="action" value="logout">خروج</button>
					</form>
				</header>
			<?php endif; ?>
			<h1><?php echo esc_html( $title ); ?></h1>
			<?php echo $body; // Internal templates escape user data at output. ?>
		</main>
		</body>
		</html>
		<?php
		exit;
	}
}
