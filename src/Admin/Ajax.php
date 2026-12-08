<?php
/**
 * Live preview of llms.txt and robots.txt from unsaved form values.
 *
 * @package Cokama\LlmsTxt
 */

namespace Cokama\LlmsTxt\Admin;

use Cokama\LlmsTxt\Support\Crawlers;
use Cokama\LlmsTxt\Support\Renderer;
use Cokama\LlmsTxt\Support\Sections;
use Cokama\LlmsTxt\Support\Settings;
use Cokama\LlmsTxt\Vendor\Cokama\Core\Core;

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
		add_action( 'admin_init', array( $this, 'register_payload_setting' ) );
		add_action( 'wp_ajax_cokama_ll_preview', array( $this, 'preview' ) );
	}

	/**
	 * Settings API sanitiser for preview JSON payloads.
	 *
	 * @return void
	 */
	public function register_payload_setting() {
		register_setting(
			'cokama_ll',
			'cokama_ll_preview_payload',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_payload' ),
				'default'           => '',
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Decode and sanitise a preview payload JSON string.
	 *
	 * @param mixed $value Raw value.
	 * @return array<string,mixed>
	 */
	public function sanitize_payload( $value ) {
		if ( is_array( $value ) ) {
			return Settings::sanitize( $value );
		}
		if ( ! is_string( $value ) ) {
			return Settings::sanitize( array() );
		}
		$decoded = json_decode( $value, true );
		return Settings::sanitize( is_array( $decoded ) ? $decoded : array() );
	}

	/**
	 * Return Markdown and full robots.txt for the posted payload.
	 *
	 * @return void
	 */
	public function preview() {
		$nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_REQUEST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'cokama_ll_preview' ) ) {
			wp_die( '-1', '', array( 'response' => 403 ) );
		}
		$cap = (string) $this->core->config( 'capability' );
		if ( ! current_user_can( $cap ? $cap : 'manage_options' ) ) {
			wp_die( esc_html__( 'You cannot run this tool.', 'cokama-llms-txt' ), '', array( 'response' => 403 ) );
		}
		$settings = array();
		if ( isset( $_POST['payload'] ) ) {
			$clean    = sanitize_option( 'cokama_ll_preview_payload', wp_unslash( $_POST['payload'] ) );
			$settings = is_array( $clean ) ? $clean : array();
		}
		$name   = Settings::site_name();
		$llms   = Renderer::render( $settings, $name, Sections::resolve( $settings ) );
		$public = (string) get_option( 'blog_public', '1' );
		$robots = Crawlers::full_robots( $settings, $public );
		wp_send_json_success(
			array(
				'llms'   => $llms,
				'robots' => $robots,
			)
		);
	}
}
