<?php
/**
 * Plugin bootstrap.
 *
 * @package IWorksIE\LlmsTxt
 */

namespace IWorksIE\LlmsTxt;

use IWorksIE\LlmsTxt\Admin\Ajax;
use IWorksIE\LlmsTxt\Admin\Screens;
use IWorksIE\LlmsTxt\Support\Crawlers;
use IWorksIE\LlmsTxt\Support\Installer;
use IWorksIE\LlmsTxt\Support\Rewrite;
use IWorksIE\LlmsTxt\Vendor\IWorksIE\Core\Core;

/**
 * Singleton plugin entry.
 */
final class Plugin {

	/**
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * @var Core|null
	 */
	private $core = null;

	/**
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * @return Core|null
	 */
	public function core() {
		return $this->core;
	}

	/**
	 * @return void
	 */
	public function boot() {
		if ( null !== $this->core ) {
			return;
		}

		Installer::maybe_upgrade();
		Rewrite::hooks();
		Crawlers::hooks();

		$this->core = Core::boot(
			array(
				'plugin_file'   => IWIELL_FILE,
				'slug'          => 'iworksie-llms-txt',
				'prefix'        => 'iwiell',
				'name'          => __( 'llms.txt & AI Crawler Control', 'iworksie-llms-txt' ),
				'version'       => IWIELL_VERSION,
				'text_domain'   => 'iworksie-llms-txt',
				'capability'    => 'manage_options',
				'wporg_url'     => 'https://wordpress.org/plugins/iworksie-llms-txt/',
				'description'   => __( 'Serves an /llms.txt file for AI tools and lets you choose which AI crawlers robots.txt allows.', 'iworksie-llms-txt' ),
				'icon'          => 'dashicons-media-text',
				'tagline'       => __( 'robots.txt is a request, not a lock. Well-behaved crawlers follow it; others may not.', 'iworksie-llms-txt' ),
				'site_page_url' => 'https://iworks.ie/wp-tools/llms-txt/',
				'service_line'  => __( 'Not sure what AI tools should see? iWorks can set it up and keep it current for you →', 'iworksie-llms-txt' ),
			)
		);

		$screens = new Screens( $this->core );
		$screens->hooks();
		$this->core->menu()->add_submenu(
			__( 'llms.txt', 'iworksie-llms-txt' ),
			__( 'llms.txt', 'iworksie-llms-txt' ),
			'iworksie-llms-txt',
			array( $screens, 'render' )
		);

		$ajax = new Ajax( $this->core );
		$ajax->hooks();
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * @param string $hook Hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( null === $this->core || false === strpos( (string) $hook, 'iworksie-llms-txt' ) ) {
			return;
		}
		wp_enqueue_script(
			'iwiell-admin',
			IWIELL_URL . 'assets/js/admin.js',
			array( 'jquery', 'iwiell-iwt-core' ),
			IWIELL_VERSION,
			true
		);
		wp_localize_script(
			'iwiell-admin',
			'iwiellAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'iwiell_preview' ),
				'strings' => array(
					'ajaxFailed'  => __( 'The preview could not run. Refresh this page and try again. If you are no longer logged in, sign in first.', 'iworksie-llms-txt' ),
					'nonceFailed' => __( 'Your login session expired. Refresh this page, then try again.', 'iworksie-llms-txt' ),
					'timeout'     => __( 'The server took too long to answer. Try again.', 'iworksie-llms-txt' ),
					'server'      => __( 'The server returned an error (HTTP 500). Look in wp-content/debug.log, then try again.', 'iworksie-llms-txt' ),
				),
			)
		);
		wp_enqueue_style(
			'iwiell-admin',
			IWIELL_URL . 'assets/css/admin.css',
			array( 'iwiell-iwt-core' ),
			IWIELL_VERSION
		);
	}
}
