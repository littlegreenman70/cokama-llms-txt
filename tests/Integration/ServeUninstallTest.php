<?php
/**
 * Serve llms.txt, exclude private/noindex, and run uninstall.php.
 *
 * @package IWorksIE\LlmsTxt
 */

namespace IWorksIE\LlmsTxt\Tests\Integration;

use IWorksIE\LlmsTxt\Support\Crawlers;
use IWorksIE\LlmsTxt\Support\Installer;
use IWorksIE\LlmsTxt\Support\Rewrite;
use IWorksIE\LlmsTxt\Support\Sections;
use IWorksIE\LlmsTxt\Support\Settings;
use WP_UnitTestCase;

/**
 * @covers \IWorksIE\LlmsTxt\Support\Rewrite
 * @covers \IWorksIE\LlmsTxt\Support\Installer
 */
final class ServeUninstallTest extends WP_UnitTestCase {

	/**
	 * Public posts appear; private, password and noindex posts do not.
	 *
	 * @return void
	 */
	public function test_content_excludes_private_password_and_noindex() {
		Installer::activate( false );
		$this->assertSame( '1.2.19', (string) get_option( 'iwiell_db_version' ) );

		self::factory()->post->create(
			array(
				'post_type'    => 'post',
				'post_status'  => 'publish',
				'post_title'   => 'Public Post',
				'post_content' => 'This is a public sentence. More.',
			)
		);
		self::factory()->post->create(
			array(
				'post_type'   => 'post',
				'post_status' => 'private',
				'post_title'  => 'Private Post',
			)
		);
		self::factory()->post->create(
			array(
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_title'    => 'Password Post',
				'post_password' => 'secret',
			)
		);
		$noi = self::factory()->post->create(
			array(
				'post_type'   => 'post',
				'post_status' => 'publish',
				'post_title'  => 'Noindex Post',
			)
		);
		update_post_meta( $noi, '_yoast_wpseo_meta-robots-noindex', '1' );

		$body = Rewrite::content( Settings::get() );
		$this->assertStringContainsString( 'Public Post', $body );
		$this->assertStringNotContainsString( 'Private Post', $body );
		$this->assertStringNotContainsString( 'Password Post', $body );
		$this->assertStringNotContainsString( 'Noindex Post', $body );
		$this->assertTrue( Sections::is_noindex( $noi ) );

		$robots = apply_filters( 'robots_txt', "User-agent: *\nDisallow:\n", '1' );
		$this->assertStringNotContainsString( 'GPTBot', $robots );

		Settings::save(
			array(
				'preset'   => Crawlers::PRESET_BLOCK_TRAINING,
				'crawlers' => Crawlers::apply_preset( Crawlers::PRESET_BLOCK_TRAINING ),
			)
		);
		$robots2 = apply_filters( 'robots_txt', "User-agent: *\nDisallow:\n", '1' );
		$this->assertStringContainsString( 'User-agent: GPTBot', $robots2 );
	}

	/**
	 * uninstall.php removes settings, version and the body cache.
	 *
	 * @return void
	 */
	public function test_uninstall_php_removes_options_and_transients() {
		Installer::activate( false );
		update_option( 'iwiell_settings', array( 'summary' => 'keep-me-not' ) );
		update_option( 'iwiell_db_version', '1.2.19' );
		set_transient( 'iwiell_llms_body', 'cached-body', 60 );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'iworksie-llms-txt/iworksie-llms-txt.php' );
		}
		include dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assertFalse( get_option( 'iwiell_settings', false ) );
		$this->assertFalse( get_option( 'iwiell_db_version', false ) );
		$this->assertFalse( get_transient( 'iwiell_llms_body' ) );
	}
}
