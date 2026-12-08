<?php
/**
 * Virtual /llms.txt serving, 404s when the plugin must not answer, and body cache.
 *
 * @package Cokama\LlmsTxt
 */

namespace Cokama\LlmsTxt\Support;

/**
 * Registers the rewrite rule and serves or 404s /llms.txt.
 */
final class Rewrite {

	const QUERY_VAR = 'cokama_ll_file';
	const CACHE_KEY = 'cokama_ll_llms_body';
	const CACHE_TTL = 3600;

	/**
	 * Hook rewrite, serving, cache invalidation and canonical skip.
	 *
	 * @return void
	 */
	public static function hooks() {
		add_action( 'init', array( self::class, 'register' ) );
		add_filter( 'query_vars', array( self::class, 'query_vars' ) );
		add_action( 'template_redirect', array( self::class, 'maybe_serve' ), 0 );
		add_filter( 'redirect_canonical', array( self::class, 'stop_canonical' ), 10, 2 );
		add_action( 'save_post', array( self::class, 'clear_cache' ) );
		add_action( 'deleted_post', array( self::class, 'clear_cache' ) );
		add_action( 'switch_theme', array( self::class, 'clear_cache' ) );
	}

	/**
	 * Add the /llms.txt rewrite (optional trailing slash).
	 *
	 * @return void
	 */
	public static function register() {
		add_rewrite_rule( '^llms\.txt$', 'index.php?' . self::QUERY_VAR . '=llms', 'top' );
		add_rewrite_rule( '^llms\.txt/$', 'index.php?' . self::QUERY_VAR . '=llms', 'top' );
	}

	/**
	 * Register the file query var.
	 *
	 * @param array<int,string> $vars Vars.
	 * @return array<int,string>
	 */
	public static function query_vars( $vars ) {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	/**
	 * Serve /llms.txt or mark a real 404 when this plugin must not answer.
	 *
	 * @return void
	 */
	public static function maybe_serve() {
		$which = get_query_var( self::QUERY_VAR );
		if ( 'full' === $which ) {
			self::mark_404();
			return;
		}
		if ( 'llms' !== $which ) {
			return;
		}
		if ( ! Conflicts::should_serve( Settings::get() ) ) {
			self::mark_404();
			return;
		}
		self::send_body( self::cached_body() );
		if ( ! defined( 'WP_TESTS_DOMAIN' ) ) {
			exit;
		}
	}

	/**
	 * Do not canonical-redirect /llms.txt to a trailing slash or the home page.
	 *
	 * @param string|false $redirect_url  Redirect target.
	 * @param string       $requested_url Requested URL.
	 * @return string|false
	 */
	public static function stop_canonical( $redirect_url, $requested_url ) {
		if ( get_query_var( self::QUERY_VAR ) ) {
			return false;
		}
		$path = wp_parse_url( (string) $requested_url, PHP_URL_PATH );
		if ( is_string( $path ) && preg_match( '#/llms\.txt/?$#', $path ) ) {
			return false;
		}
		return $redirect_url;
	}

	/**
	 * Headers sent with a successful /llms.txt response.
	 *
	 * @return array<int,string>
	 */
	public static function serve_header_list() {
		return array(
			'Content-Type: text/plain; charset=utf-8',
			'Cache-Control: public, max-age=' . (string) self::CACHE_TTL,
			'X-Content-Type-Options: nosniff',
		);
	}

	/**
	 * Cached Markdown body, rebuilt when the transient is empty.
	 *
	 * @return string
	 */
	public static function cached_body() {
		$cached = get_transient( self::CACHE_KEY );
		if ( is_string( $cached ) ) {
			return $cached;
		}
		$body = self::content();
		set_transient( self::CACHE_KEY, $body, self::CACHE_TTL );
		return $body;
	}

	/**
	 * Build the llms.txt body from current settings.
	 *
	 * @param array<string,mixed>|null $settings Settings.
	 * @return string
	 */
	public static function content( $settings = null ) {
		if ( null === $settings ) {
			$settings = Settings::get();
		}
		$name     = Settings::site_name();
		$sections = Sections::resolve( $settings );
		return Renderer::render( $settings, $name, $sections );
	}

	/**
	 * Drop the cached body.
	 *
	 * @return void
	 */
	public static function clear_cache() {
		delete_transient( self::CACHE_KEY );
	}

	/**
	 * Mark the request as a 404 and send no-cache headers.
	 *
	 * @return void
	 */
	private static function mark_404() {
		global $wp_query;
		if ( $wp_query instanceof \WP_Query ) {
			$wp_query->set_404();
		}
		status_header( 404 );
		nocache_headers();
	}

	/**
	 * Send the text/plain body and cache headers.
	 *
	 * @param string $body Body.
	 * @return void
	 */
	private static function send_body( $body ) {
		if ( ! headers_sent() ) {
			foreach ( self::serve_header_list() as $header ) {
				header( $header );
			}
		}
		status_header( 200 );
		$out = fopen( 'php://output', 'wb' );
		if ( false !== $out ) {
			fwrite( $out, $body ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- text/plain body to php://output.
			fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- text/plain body to php://output.
		}
	}
}
