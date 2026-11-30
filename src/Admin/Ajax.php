<?php
/**
 * Live preview of llms.txt and robots.txt from unsaved form values.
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
 * AJAX preview handler.
 */
final class Ajax {

	/**
	 * Shared tools-core instance.
	 *
	 * @var Core
	 */
	private $core;

	/**
	 * Store the shared core.
	 *
	 * @param Core $core Core.
	 */
	public function __construct( Core $core ) {
		$this->core = $core;
	}

	/**
	 * Hook the preview action.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'wp_ajax_iwiell_preview', array( $this, 'preview' ) );
	}

	/**
	 * Return Markdown and full robots.txt for the posted payload.
	 *
	 * @return void
	 */
	public function preview() {
		$nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_REQUEST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'iwiell_preview' ) ) {
			wp_die( '-1', '', array( 'response' => 403 ) );
		}
		$cap = (string) $this->core->config( 'capability' );
		if ( ! current_user_can( $cap ? $cap : 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot run this tool.', 'iworksie-llms-txt' ), '', array( 'response' => 403 ) );
		}
		$raw      = isset( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$decoded  = is_string( $raw ) ? json_decode( $raw, true ) : array();
		$input    = is_array( $decoded ) ? $decoded : array();
		$settings = Settings::sanitize( $input );
		$name     = Settings::site_name();
		$llms     = Renderer::render( $settings, $name, Sections::resolve( $settings ) );
		$public   = (string) get_option( 'blog_public', '1' );
		$robots   = Crawlers::full_robots( $settings, $public );
		wp_send_json_success(
			array(
				'llms'   => $llms,
				'robots' => $robots,
			)
		);
	}
}
