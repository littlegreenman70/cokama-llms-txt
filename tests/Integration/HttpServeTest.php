<?php
/**
 * HTTP serving, 404s, deactivation and canonical skip.
 *
 * @package IWorksIE\LlmsTxt
 */

namespace IWorksIE\LlmsTxt\Tests\Integration;

use IWorksIE\LlmsTxt\Support\Conflicts;
use IWorksIE\LlmsTxt\Support\Installer;
use IWorksIE\LlmsTxt\Support\Rewrite;
use IWorksIE\LlmsTxt\Support\Settings;
use WP_UnitTestCase;

/**
 * @covers \IWorksIE\LlmsTxt\Support\Rewrite
 */
final class HttpServeTest extends WP_UnitTestCase {

	/**
	 * Pretty permalinks and rewrite rules for /llms.txt.
	 *
	 * @return void
	 */
	private function pretty_permalinks() {
		$this->set_permalink_structure( '/%postname%/' );
		Installer::activate( false );
		Rewrite::register();
		flush_rewrite_rules( false );
	}

	/**
	 * /llms.txt is 200 text/plain with a decoded site name.
	 *
	 * @return void
	 */
	public function test_http_llms_txt_is_plain_text_200() {
		update_option( 'blogname', 'Smith & Sons’ Shop' );
		$this->pretty_permalinks();
		$this->go_to( home_url( '/llms.txt' ) );
		$this->assertSame( 'llms', get_query_var( Rewrite::QUERY_VAR ) );

		ob_start();
		Rewrite::maybe_serve();
		$body = ob_get_clean();

		$this->assertStringContainsString( 'Smith & Sons’ Shop', $body );
		$this->assertStringNotContainsString( '&amp;', $body );
		$this->assertContains( 'Content-Type: text/plain; charset=utf-8', Rewrite::serve_header_list() );
		$this->assertFalse( is_404() );
	}

	/**
	 * A conflict yields a 404, not the home page as 200.
	 *
	 * @return void
	 */
	public function test_conflict_serves_404_not_home() {
		$this->pretty_permalinks();
		$path = ( function_exists( 'get_home_path' ) ? get_home_path() : ABSPATH ) . 'llms.txt';
		file_put_contents( $path, 'physical' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$this->assertTrue( Conflicts::physical_llms() );
		$this->assertFalse( Conflicts::should_serve( Settings::get() ) );

		$this->go_to( home_url( '/llms.txt' ) );
		Rewrite::maybe_serve();
		$this->assertTrue( is_404() );
		$this->assertFalse( is_front_page() );
		unlink( $path );
	}

	/**
	 * /llms.txt/ is not redirected to the home page.
	 *
	 * @return void
	 */
	public function test_trailing_slash_is_not_canonical_redirected_home() {
		$this->pretty_permalinks();
		$slashed = home_url( '/llms.txt/' );
		$bare    = home_url( '/llms.txt' );
		$this->assertFalse( Rewrite::stop_canonical( $slashed, $bare ) );
		$this->assertFalse( Rewrite::stop_canonical( false, $slashed ) );
		$this->go_to( $slashed );
		$this->assertSame( 'llms', get_query_var( Rewrite::QUERY_VAR ) );
		ob_start();
		Rewrite::maybe_serve();
		$body = ob_get_clean();
		$this->assertNotSame( '', $body );
		$this->assertFalse( is_404() );
	}

	/**
	 * After deactivation, /llms.txt is a 404, not the home page.
	 *
	 * @return void
	 */
	public function test_deactivate_llms_txt_is_404_not_home() {
		$this->pretty_permalinks();
		$this->go_to( home_url( '/llms.txt' ) );
		ob_start();
		Rewrite::maybe_serve();
		$served = ob_get_clean();
		$this->assertNotSame( '', $served );

		Installer::deactivate( false );
		$this->assertFalse( get_option( 'rewrite_rules' ) );

		remove_action( 'init', array( Rewrite::class, 'register' ) );
		global $wp_rewrite;
		$wp_rewrite->extra_rules_top = array();
		$wp_rewrite->init();
		$wp_rewrite->flush_rules( false );

		$this->go_to( home_url( '/llms.txt' ) );
		$this->assertSame( '', (string) get_query_var( Rewrite::QUERY_VAR ) );
		$this->assertFalse( is_front_page() );
	}

	/**
	 * /llms-full.txt is not served.
	 *
	 * @return void
	 */
	public function test_llms_full_txt_is_404() {
		$this->pretty_permalinks();
		$this->go_to( home_url( '/llms-full.txt' ) );
		$this->assertSame( '', (string) get_query_var( Rewrite::QUERY_VAR ) );
		set_query_var( Rewrite::QUERY_VAR, 'full' );
		Rewrite::maybe_serve();
		$this->assertTrue( is_404() );
	}
}
