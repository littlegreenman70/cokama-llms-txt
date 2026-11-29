<?php
/**
 * Preview AJAX (LT3). Action is iwiell_preview, not {prefix}_run_check (core owns that).
 *
 * @package IWorksIE\LlmsTxt
 */

namespace IWorksIE\LlmsTxt\Admin;

use IWorksIE\LlmsTxt\Support\Crawlers;
use IWorksIE\LlmsTxt\Support\Renderer;
use IWorksIE\LlmsTxt\Support\Sections;
use IWorksIE\LlmsTxt\Support\Settings;
use IWorksIE\LlmsTxt\Vendor\IWorksIE\Core\Core;

/**
 * AJAX.
 */
final class Ajax {

	/**
	 * @var Core
	 */
	private $core;

	/**
	 * @param Core $core Core.
	 */
	public function __construct( Core $core ) {
		$this->core = $core;
	}

	/**
	 * @return void
	 */
	public function hooks() {
		add_action( 'wp_ajax_iwiell_preview', array( $this, 'preview' ) );
	}

	/**
	 * @return void
	 */
	public function preview() {
		check_ajax_referer( 'iwiell_preview', 'nonce' );
		$cap = (string) $this->core->config( 'capability' );
		if ( ! current_user_can( $cap ? $cap : 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You cannot run this tool.', 'iworksie-llms-txt' ) ), 403 );
		}
		$raw      = isset( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$decoded  = is_string( $raw ) ? json_decode( $raw, true ) : array();
		$input    = is_array( $decoded ) ? $decoded : array();
		$settings = Settings::sanitize( $input );
		$name     = (string) get_bloginfo( 'name', 'display' );
		$llms     = Renderer::render( $settings, $name, Sections::resolve( $settings ) );
		$public   = (string) get_option( 'blog_public', '1' );
		$extra    = Crawlers::extra_robots( $settings, $public );
		wp_send_json_success(
			array(
				'llms'   => $llms,
				'robots' => $extra,
			)
		);
	}
}
