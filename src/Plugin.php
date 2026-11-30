<?php
/**
 * Plugin bootstrap: rewrite, crawlers, admin screens and assets.
 *
 * @package IWorksIE\LlmsTxt
 */

namespace IWorksIE\LlmsTxt;

use IWorksIE\LlmsTxt\Admin\Ajax;
use IWorksIE\LlmsTxt\Admin\Screens;
use IWorksIE\LlmsTxt\Support\Crawlers;
use IWorksIE\LlmsTxt\Support\Installer;
use IWorksIE\LlmsTxt\Support\Rewrite;
use IWorksIE\LlmsTxt\Support\Settings;
use IWorksIE\LlmsTxt\Vendor\IWorksIE\Core\Core;

/**
 * Singleton plugin entry.
 */
final class Plugin {

	/**
	 * Shared instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Shared tools-core instance.
	 *
	 * @var Core|null
	 */
	private $core = null;

	/**
	 * Shared plugin instance.
	 *
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Tools-core instance after boot.
	 *
	 * @return Core|null
	 */
	public function core() {
		return $this->core;
	}

	/**
	 * Register rewrite, crawlers, menu and AJAX.
	 *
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
	 * Enqueue admin script, localized labels and stylesheet.
	 *
	 * @param string $hook Hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( null === $this->core || false === strpos( (string) $hook, 'iworksie-llms-txt' ) ) {
			return;
		}
		$types = array();
		foreach ( Settings::allowed_post_types() as $name ) {
			$obj = get_post_type_object( $name );
			if ( ! $obj ) {
				continue;
			}
			$types[] = array(
				'name'  => $name,
				'label' => (string) $obj->labels->singular_name,
			);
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
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'iwiell_preview' ),
				'postTypes' => $types,
				'strings'   => array(
					'ajaxFailed'      => __( 'The preview could not run. Refresh this page and try again. If you are no longer logged in, sign in first.', 'iworksie-llms-txt' ),
					'nonceFailed'     => __( 'Your login session expired. Refresh this page, then try again.', 'iworksie-llms-txt' ),
					'timeout'         => __( 'The server took too long to answer. Try again.', 'iworksie-llms-txt' ),
					'server'          => __( 'The server returned an error (HTTP 500). Look in wp-content/debug.log, then try again.', 'iworksie-llms-txt' ),
					'sectionTitle'    => __( 'Section title', 'iworksie-llms-txt' ),
					'source'          => __( 'Source', 'iworksie-llms-txt' ),
					'fromPostType'    => __( 'From a post type', 'iworksie-llms-txt' ),
					'manualLinks'     => __( 'Manual links', 'iworksie-llms-txt' ),
					'postType'        => __( 'Post type', 'iworksie-llms-txt' ),
					'addLink'         => __( 'Add link', 'iworksie-llms-txt' ),
					'remove'          => __( 'Remove', 'iworksie-llms-txt' ),
					'linkUrl'         => __( 'Link URL', 'iworksie-llms-txt' ),
					'linkTitle'       => __( 'Link title', 'iworksie-llms-txt' ),
					'linkDescription' => __( 'Link description', 'iworksie-llms-txt' ),
					'moveSectionUp'   => __( 'Move section up', 'iworksie-llms-txt' ),
					'moveSectionDown' => __( 'Move section down', 'iworksie-llms-txt' ),
					'moveLinkUp'      => __( 'Move link up', 'iworksie-llms-txt' ),
					'moveLinkDown'    => __( 'Move link down', 'iworksie-llms-txt' ),
					'sectionDefault'  => __( 'Section', 'iworksie-llms-txt' ),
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
