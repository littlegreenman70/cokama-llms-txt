<?php
/**
 * Network activation and uninstall.
 *
 * @package IWorksIE\LlmsTxt
 */

namespace IWorksIE\LlmsTxt\Tests\Integration;

use IWorksIE\LlmsTxt\Support\Installer;
use WP_UnitTestCase;

/**
 * @covers \IWorksIE\LlmsTxt\Support\Installer
 * @group ms-required
 */
final class MultisiteTest extends WP_UnitTestCase {

	/**
	 * Skip when this PHPUnit run is not WordPress multisite.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only.' );
		}
	}

	/**
	 * Network activation writes the version option on every site.
	 *
	 * @return void
	 */
	public function test_network_activate_installs_on_each_site() {
		$ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);
		$this->assertNotEmpty( $ids );
		Installer::activate( true );
		foreach ( $ids as $id ) {
			switch_to_blog( (int) $id );
			$this->assertSame( '1.2.19', (string) get_option( 'iwiell_db_version' ) );
			$this->assertNotFalse( get_option( 'iwiell_settings', false ) );
			restore_current_blog();
		}
	}

	/**
	 * Network uninstall removes settings on every site.
	 *
	 * @return void
	 */
	public function test_network_uninstall_removes_settings_on_each_site() {
		Installer::activate( true );
		Installer::uninstall();
		$ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);
		foreach ( $ids as $id ) {
			switch_to_blog( (int) $id );
			$this->assertFalse( get_option( 'iwiell_settings', false ) );
			$this->assertFalse( get_option( 'iwiell_db_version', false ) );
			restore_current_blog();
		}
	}
}
