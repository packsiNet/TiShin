<?php
namespace LuxeCommerce\Infrastructure;

use LuxeCommerce\Admin\StorePortal;

defined( 'ABSPATH' ) || exit;

final class SiteDomains {
	private const SHOP = 't-shin.ir';
	private const ADMIN = 'admin.t-shin.ir';
	private const PANEL = 'panel.t-shin.ir';
	private const ADMIN_AJAX = '/wp-admin/admin-ajax.php';

	public static function register(): void {
		if ( ! defined( 'LUXE_SITE_DOMAINS' ) || ! LUXE_SITE_DOMAINS || is_multisite() ) {
			return;
		}

		add_filter( 'allowed_redirect_hosts', static function ( array $hosts ): array {
			return array_merge( $hosts, array( self::SHOP, self::ADMIN, self::PANEL ) );
		} );
		add_filter( 'admin_url', array( self::class, 'admin_url' ), 10, 2 );
		add_filter( 'site_url', array( self::class, 'login_url' ), 10, 2 );
		add_filter( 'rest_url', static function ( string $url ): string {
			return self::on_host( $url, self::request_host() );
		} );
		add_filter( 'page_link', array( self::class, 'account_url' ), 10, 2 );
		add_filter( 'redirect_canonical', static function ( $url ) {
			return $url && self::PANEL === self::request_host() && self::is_account()
				? self::on_host( $url, self::PANEL ) : $url;
		} );
		add_action( 'plugins_loaded', array( self::class, 'route_admin' ), 0 );
		add_action( 'login_init', static function (): void {
			// Keep the native WordPress password reset on the admin login screen.
			remove_filter( 'lostpassword_url', 'wc_lostpassword_url' );
		} );
		// REST dispatches during parse_request and WooCommerce AJAX at priority 0.
		add_action( 'template_redirect', array( self::class, 'route_page' ), 1 );
	}

	private static function request_host(): string {
		return match ( strtolower( $_SERVER['HTTP_HOST'] ?? '' ) ) {
			self::SHOP, self::SHOP . ':443' => self::SHOP,
			self::ADMIN, self::ADMIN . ':443' => self::ADMIN,
			self::PANEL, self::PANEL . ':443' => self::PANEL,
			default => '',
		};
	}

	public static function is_store_host(): bool {
		return ! defined( 'LUXE_SITE_DOMAINS' ) || ! LUXE_SITE_DOMAINS || is_multisite() || self::ADMIN === self::request_host();
	}

	public static function store_url( string $path ): string {
		$url = home_url( $path );
		return defined( 'LUXE_SITE_DOMAINS' ) && LUXE_SITE_DOMAINS && ! is_multisite()
			? self::on_host( $url, self::ADMIN ) : $url;
	}

	private static function on_host( string $url, string $host ): string {
		$parts = wp_parse_url( $url );
		if ( '' === $host || ! in_array( $parts['host'] ?? '', array( self::SHOP, self::ADMIN, self::PANEL ), true ) ) {
			return $url;
		}

		return 'https://' . $host . ( $parts['path'] ?? '' )
			. ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' )
			. ( isset( $parts['fragment'] ) ? '#' . $parts['fragment'] : '' );
	}

	public static function admin_url( string $url, ?string $path ): string {
		$request_host = self::request_host();
		$script = '/wp-admin/' . ltrim( explode( '?', $path ?? '', 2 )[0], '/' );
		$host = self::ADMIN_AJAX === $script && '' !== $request_host
			? $request_host : self::ADMIN;
		return self::on_host( $url, $host );
	}

	public static function login_url( string $url, ?string $path ): string {
		return 'wp-login.php' === ltrim( explode( '?', $path ?? '', 2 )[0], '/' )
			? self::on_host( $url, self::ADMIN ) : $url;
	}

	private static function account_id(): int {
		return function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'myaccount' ) : 0;
	}

	private static function is_account(): bool {
		$id = self::account_id();
		return $id > 0 && is_page( $id );
	}

	public static function account_url( string $url, int $id ): string {
		return $id === self::account_id() ? self::on_host( $url, self::PANEL ) : $url;
	}

	public static function route_admin(): void {
		$host = self::request_host();
		if ( '' === $host || self::ADMIN === $host ) {
			return;
		}

		$uri = $_SERVER['REQUEST_URI'] ?? '/';
		$path = explode( '?', $uri, 2 )[0];
		if ( '/wp-login.php' === $path || ( self::ADMIN_AJAX !== $path && preg_match( '~^/wp-admin(?:/|$)~', $path ) ) ) {
			self::redirect( 'https://' . self::ADMIN . $uri );
		}
	}

	public static function route_page(): void {
		$host = self::request_host();
		if ( '' === $host || wp_doing_ajax() || ( defined( 'WC_DOING_AJAX' ) && WC_DOING_AJAX ) ) {
			return;
		}

		$uri = wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' );
		if ( ! str_starts_with( $uri, '/' ) ) {
			return;
		}

		list( $path, $query ) = array_pad( explode( '?', $uri, 2 ), 2, '' );
		if ( self::is_account() ) {
			if ( self::PANEL !== $host ) {
				self::redirect( 'https://' . self::PANEL . $uri );
			}
			header( 'X-Robots-Tag: noindex' );
			return;
		}

		if ( self::ADMIN === $host && '/' === $path && is_front_page() ) {
			self::redirect( StorePortal::url() );
		}

		if ( self::PANEL === $host && '/' === $path && is_front_page() && self::account_id() > 0 ) {
			$url = get_permalink( self::account_id() );
			if ( $url ) {
				self::redirect( $query ? $url . ( str_contains( $url, '?' ) ? '&' : '?' ) . $query : $url );
			}
		}

		if ( self::SHOP !== $host ) {
			self::redirect( 'https://' . self::SHOP . $uri );
		}
	}

	private static function redirect( string $url ): void {
		nocache_headers();
		$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
		if ( wp_safe_redirect( $url, in_array( $method, array( 'GET', 'HEAD' ), true ) ? 302 : 307 ) ) {
			exit;
		}
	}
}
