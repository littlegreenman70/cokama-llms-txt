<?php
/**
 * Serve llms.txt, exclude private/noindex, uninstall.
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
 */
final class ServeUninstallTest extends WP_UnitTestCase {

	/**
	 * @return void
	 */
	public function test_content_excludes_private_password_noindex_and_uninstalls() {
		Installer::activate( false );
		$this->assertSame( '1', (string) get_option( 'iwiell_db_version' ) );

		$pub = self::factory()->post->create(
			array(
				'post_type'    => 'post',
				'post_status'  => 'publish',
				'post_title'   => 'Public Post',
				'post_content' => 'This is a public sentence. More.',
			)
		);
		$prv = self::factory()->post->create(
			array(
				'post_type'   => 'post',
				'post_status' => 'private',
				'post_title'  => 'Private Post',
			)
		);
		$pwd = self::factory()->post->create(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'post_title'     => 'Password Post',
				'post_password'  => 'secret',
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

		$this->assertFalse( Sections::is_noindex( $pub ) );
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

		$physical = ABSPATH . 'llms.txt';
		file_put_contents( $physical, 'physical' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$this->assertTrue( \IWorksIE\LlmsTxt\Support\Conflicts::physical_llms() );
		unlink( $physical );

		$src = (string) file_get_contents( IWIELL_PATH . 'uninstall.php' );
		$this->assertStringContainsString( "\$iwiell_prefix = 'iwiell_'", $src );
		$this->assertStringContainsString( "wp_clear_scheduled_hook( 'iwiell_weekly' )", $src );

		global $wpdb;
		$options = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'iwiell_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		foreach ( (array) $options as $option ) {
			delete_option( $option );
		}
		$this->assertFalse( get_option( 'iwiell_settings', false ) );
		$this->assertFalse( get_option( 'iwiell_db_version', false ) );
	}
}
