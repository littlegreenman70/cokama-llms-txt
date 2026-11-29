<?php
/**
 * Virtual /llms.txt and optional /llms-full.txt (LT1).
 *
 * @package IWorksIE\LlmsTxt
 */

namespace IWorksIE\LlmsTxt\Support;

/**
 * Rewrite + template_redirect.
 */
final class Rewrite {

	const QUERY_VAR = 'iwiell_file';

	/**
	 * @return void
	 */
	public static function hooks() {
		add_action( 'init', array( self::class, 'register' ) );
		add_filter( 'query_vars', array( self::class, 'query_vars' ) );
		add_action( 'template_redirect', array( self::class, 'maybe_serve' ), 0 );
	}

	/**
	 * @return void
	 */
	public static function register() {
		add_rewrite_rule( '^llms\.txt$', 'index.php?' . self::QUERY_VAR . '=llms', 'top' );
		add_rewrite_rule( '^llms-full\.txt$', 'index.php?' . self::QUERY_VAR . '=full', 'top' );
	}

	/**
	 * @param array<int,string> $vars Vars.
	 * @return array<int,string>
	 */
	public static function query_vars( $vars ) {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	/**
	 * @return void
	 */
	public static function maybe_serve() {
		$which = get_query_var( self::QUERY_VAR );
		if ( 'llms' !== $which && 'full' !== $which ) {
			return;
		}
		$settings = Settings::get();
		if ( 'full' === $which && empty( $settings['full_enabled'] ) ) {
			return;
		}
		if ( ! Conflicts::should_serve( $settings ) ) {
			return;
		}
		$body = self::content( $settings );
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		status_header( 200 );
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text/plain body; Renderer escapes Markdown.
		exit;
	}

	/**
	 * @param array<string,mixed>|null $settings Settings.
	 * @return string
	 */
	public static function content( $settings = null ) {
		if ( null === $settings ) {
			$settings = Settings::get();
		}
		$name     = (string) get_bloginfo( 'name', 'display' );
		$sections = Sections::resolve( $settings );
		return Renderer::render( $settings, $name, $sections );
	}

	/**
	 * Drop rewrite rules on deactivation.
	 *
	 * @return void
	 */
	public static function flush_off() {
		flush_rewrite_rules( false );
	}
}
