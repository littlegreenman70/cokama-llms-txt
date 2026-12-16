<?php
/**
 * Main admin screen translates under de_DE.
 *
 * @package Cokama\LlmsTxt
 */

namespace Cokama\LlmsTxt\Tests\Integration;

use Cokama\LlmsTxt\Admin\Screens;
use Cokama\LlmsTxt\Plugin;
use WP_UnitTestCase;

/**
 * Proof test for the bundled German translation catalog.
 */
final class TranslationTest extends WP_UnitTestCase {

	/**
	 * Render the main screen and assert a known German string appears while the English does not.
	 *
	 * @return void
	 */
	public function test_main_screen_is_translated_in_german() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$switched = switch_to_locale( 'de_DE' );
		$loaded   = load_textdomain( 'cokama-llms-txt', COKAMA_LL_PATH . 'languages/cokama-llms-txt-de_DE.mo' );
		try {
			$this->assertTrue( $switched );
			$this->assertTrue( $loaded );
			$plugin = Plugin::instance();
			$core   = $plugin->core();
			if ( null === $core ) {
				$plugin->boot();
				$core = $plugin->core();
			}
			$this->assertNotNull( $core );
		$screens = new Screens( $core );
			ob_start();
			$screens->render();
			$html = (string) ob_get_clean();
			$this->assertStringContainsString( 'KI-Crawler', $html );
			$this->assertStringNotContainsString( 'AI crawlers', $html );
		} finally {
			restore_previous_locale();
		}
	}
}
