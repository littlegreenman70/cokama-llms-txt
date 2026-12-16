<?php
/**
 * Nonce and capability checks on save and preview.
 *
 * @package Cokama\LlmsTxt
 */

namespace Cokama\LlmsTxt\Tests\Integration;

use Cokama\LlmsTxt\Admin\Ajax;
use Cokama\LlmsTxt\Admin\Screens;
use Cokama\LlmsTxt\Plugin;
use WP_UnitTestCase;

/**
 * @covers \Cokama\LlmsTxt\Admin\Screens
 * @covers \Cokama\LlmsTxt\Admin\Ajax
 */
final class SavePreviewAuthTest extends WP_UnitTestCase {

	/**
	 * Save dies without manage_options.
	 *
	 * @return void
	 */
	public function test_save_requires_capability() {
		Plugin::instance()->boot();
		$user = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $user );
		$_POST['_wpnonce'] = wp_create_nonce( 'cokama_ll_save' );
		$this->expectException( 'WPDieException' );
		( new Screens( Plugin::instance()->core() ) )->save();
	}

	/**
	 * Save dies without a valid nonce.
	 *
	 * @return void
	 */
	public function test_save_requires_nonce() {
		Plugin::instance()->boot();
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin );
		$_POST['_wpnonce'] = 'nope';
		$this->expectException( 'WPDieException' );
		( new Screens( Plugin::instance()->core() ) )->save();
	}

	/**
	 * Preview dies without a valid nonce.
	 *
	 * @return void
	 */
	public function test_preview_requires_nonce() {
		Plugin::instance()->boot();
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin );
		$_REQUEST['nonce'] = 'nope';
		$_POST['nonce']    = 'nope';
		$this->expectException( 'WPDieException' );
		( new Ajax( Plugin::instance()->core() ) )->preview();
	}

	/**
	 * Preview dies without manage_options.
	 *
	 * @return void
	 */
	public function test_preview_requires_capability() {
		Plugin::instance()->boot();
		$user = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $user );
		$nonce             = wp_create_nonce( 'cokama_ll_preview' );
		$_REQUEST['nonce'] = $nonce;
		$_POST['nonce']    = $nonce;
		$this->expectException( 'WPDieException' );
		( new Ajax( Plugin::instance()->core() ) )->preview();
	}
}
