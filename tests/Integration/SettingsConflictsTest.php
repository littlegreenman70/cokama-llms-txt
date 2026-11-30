<?php
/**
 * Settings sanitization, entities, post types and conflict matrix.
 *
 * @package IWorksIE\LlmsTxt
 */

namespace IWorksIE\LlmsTxt\Tests\Integration;

use IWorksIE\LlmsTxt\Support\Conflicts;
use IWorksIE\LlmsTxt\Support\Crawlers;
use IWorksIE\LlmsTxt\Support\Installer;
use IWorksIE\LlmsTxt\Support\Rewrite;
use IWorksIE\LlmsTxt\Support\Sections;
use IWorksIE\LlmsTxt\Support\Settings;
use WP_UnitTestCase;

/**
 * @covers \IWorksIE\LlmsTxt\Support\Settings
 * @covers \IWorksIE\LlmsTxt\Support\Conflicts
 */
final class SettingsConflictsTest extends WP_UnitTestCase {

	/**
	 * Non-public post types are rejected at sanitize and at render.
	 *
	 * @return void
	 */
	public function test_sanitize_rejects_non_public_post_types() {
		$clean = Settings::sanitize(
			array(
				'sections' => array(
					array(
						'title'     => 'Blocks',
						'mode'      => 'query',
						'post_type' => 'wp_block',
					),
					array(
						'title'     => 'Posts',
						'mode'      => 'query',
						'post_type' => 'post',
					),
				),
			)
		);
		$this->assertSame( 'page', $clean['sections'][0]['post_type'] );
		$this->assertSame( 'post', $clean['sections'][1]['post_type'] );
		$this->assertSame( array(), Sections::query_items( array( 'post_type' => 'wp_block', 'max' => 5 ), true ) );
	}

	/**
	 * Named presets and custom crawler maps sanitize cleanly.
	 *
	 * @return void
	 */
	public function test_sanitize_presets_and_custom() {
		$allow = Settings::sanitize( array( 'preset' => Crawlers::PRESET_ALLOW_ALL ) );
		$this->assertSame( Crawlers::PRESET_ALLOW_ALL, $allow['preset'] );
		$this->assertSame( 'allow', $allow['crawlers']['GPTBot'] );

		$bogus = Settings::sanitize( array( 'preset' => 'not-a-preset' ) );
		$this->assertSame( Crawlers::PRESET_ALLOW_ALL, $bogus['preset'] );

		$custom = Settings::sanitize(
			array(
				'preset'   => Crawlers::PRESET_CUSTOM,
				'crawlers' => array(
					'GPTBot'       => 'block',
					'ChatGPT-User' => 'allow',
				),
			)
		);
		$this->assertSame( Crawlers::PRESET_CUSTOM, $custom['preset'] );
		$this->assertSame( 'block', $custom['crawlers']['GPTBot'] );
		$this->assertSame( 'allow', $custom['crawlers']['ChatGPT-User'] );
	}

	/**
	 * Saved entities in the summary are decoded on upgrade.
	 *
	 * @return void
	 */
	public function test_upgrade_decodes_saved_entities() {
		update_option(
			'iwiell_settings',
			array(
				'summary'      => 'Smith &amp; Sons&rsquo; Shop',
				'extra'        => 'We&rsquo;re &quot;the best&quot; &amp; cheapest',
				'full_enabled' => true,
			)
		);
		Settings::upgrade_stored();
		$stored = get_option( 'iwiell_settings' );
		$this->assertSame( 'Smith & Sons’ Shop', $stored['summary'] );
		$this->assertSame( 'We’re "the best" & cheapest', $stored['extra'] );
		$this->assertArrayNotHasKey( 'full_enabled', $stored );
	}

	/**
	 * Site name and tagline with ampersands and quotes are not HTML-escaped in the file.
	 *
	 * @return void
	 */
	public function test_entities_not_escaped_in_llms_txt() {
		update_option( 'blogname', 'Smith & Sons’ Shop' );
		update_option( 'blogdescription', 'We’re "the best" & cheapest' );
		delete_option( 'iwiell_settings' );
		Installer::activate( false );
		$body = Rewrite::content( Settings::get() );
		$this->assertStringContainsString( 'Smith & Sons’ Shop', $body );
		$this->assertStringContainsString( 'We’re "the best" & cheapest', $body );
		$this->assertStringNotContainsString( '&amp;', $body );
		$this->assertStringNotContainsString( '&quot;', $body );
		$this->assertStringNotContainsString( '&#039;', $body );
	}

	/**
	 * should_serve matrix: physical and plain always block; other plugins yield to the override.
	 *
	 * @return void
	 */
	public function test_should_serve_matrix() {
		$this->set_permalink_structure( '/%postname%/' );
		$settings = Settings::defaults();
		$this->assertTrue( Conflicts::should_serve( $settings ) );

		$this->set_permalink_structure( '' );
		$this->assertFalse( Conflicts::should_serve( $settings ) );
		$settings['use_iworks_llms'] = true;
		$this->assertFalse( Conflicts::should_serve( $settings ) );

		$this->set_permalink_structure( '/%postname%/' );
		$settings['use_iworks_llms'] = false;
		$path                        = ( function_exists( 'get_home_path' ) ? get_home_path() : ABSPATH ) . 'llms.txt';
		file_put_contents( $path, 'physical' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$this->assertFalse( Conflicts::should_serve( $settings ) );
		$settings['use_iworks_llms'] = true;
		$this->assertFalse( Conflicts::should_serve( $settings ) );
		unlink( $path );
	}

	/**
	 * “Use iWorks.ie's instead” wins over a simulated Rank Math llms.txt module.
	 *
	 * @return void
	 */
	public function test_override_wins_over_rank_math() {
		if ( ! defined( 'RANK_MATH_VERSION' ) ) {
			define( 'RANK_MATH_VERSION', '1.0-test' );
		}
		update_option( 'rank_math_modules', array( 'llms-txt' ) );
		$this->set_permalink_structure( '/%postname%/' );
		$settings                    = Settings::defaults();
		$settings['use_iworks_llms'] = false;
		$this->assertSame( 'Rank Math', Conflicts::other_plugin() );
		$this->assertFalse( Conflicts::should_serve( $settings ) );

		$settings['use_iworks_llms'] = true;
		$this->assertTrue( Conflicts::should_serve( $settings ) );
		$this->assertSame( 0, has_action( 'template_redirect', array( Rewrite::class, 'maybe_serve' ) ) );
	}
}
