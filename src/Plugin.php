<?php
/**
 * Plugin bootstrap: rewrite, crawlers, admin screens and assets.
 *
 * @package Cokama\LlmsTxt
 */

namespace Cokama\LlmsTxt;

use Cokama\LlmsTxt\Admin\Ajax;
use Cokama\LlmsTxt\Admin\Screens;
use Cokama\LlmsTxt\Support\Crawlers;
use Cokama\LlmsTxt\Support\Installer;
use Cokama\LlmsTxt\Support\Rewrite;
use Cokama\LlmsTxt\Support\Settings;
use Cokama\LlmsTxt\Vendor\Cokama\Core\Core;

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
				'plugin_file'   => COKAMA_LL_FILE,
				'slug'          => 'cokama-llms-txt',
				'prefix'        => 'cokama_ll',
				'name'          => __( 'llms.txt & AI Crawler Control', 'cokama-llms-txt' ),
				'version'       => COKAMA_LL_VERSION,
				'text_domain'   => 'cokama-llms-txt',
				'capability'    => 'manage_options',
				'wporg_url'     => 'https://wordpress.org/plugins/cokama-llms-txt/',
				'description'   => __( 'Serves an /llms.txt file for AI tools and lets you choose which AI crawlers robots.txt allows.', 'cokama-llms-txt' ),
				'icon'          => 'dashicons-media-text',
				'tagline'       => __( 'robots.txt is a request, not a lock. Well-behaved crawlers follow it; others may not.', 'cokama-llms-txt' ),
				'site_page_url' => 'https://cokama.com/plugins/llms-txt/',
				'service_line'  => __( 'Not sure what AI tools should see? iWorks Ireland can set it up and keep it current for you →', 'cokama-llms-txt' ),
			)
		);

		$screens = new Screens( $this->core );
		$screens->hooks();
		$this->core->menu()->add_submenu(
			__( 'llms.txt', 'cokama-llms-txt' ),
			__( 'llms.txt', 'cokama-llms-txt' ),
			'cokama-llms-txt',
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
		if ( null === $this->core || false === strpos( (string) $hook, 'cokama-llms-txt' ) ) {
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
			'cokama-ll-admin',
			COKAMA_LL_URL . 'assets/js/admin.js',
			array( 'jquery', 'cokama_ll-iwt-core', 'wp-i18n' ),
			COKAMA_LL_VERSION,
			true
		);
		wp_set_script_translations( 'cokama-ll-admin', 'cokama-llms-txt', COKAMA_LL_PATH . 'languages' );
		wp_localize_script(
			'cokama-ll-admin',
			'cokama_llAdmin',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'cokama_ll_preview' ),
				'postTypes' => $types,
				'strings'   => array(
					'ajaxFailed'      => __( 'The preview could not run. Refresh this page and try again. If you are no longer logged in, sign in first.', 'cokama-llms-txt' ),
					'nonceFailed'     => __( 'Your login session expired. Refresh this page, then try again.', 'cokama-llms-txt' ),
					'timeout'         => __( 'The server took too long to answer. Try again.', 'cokama-llms-txt' ),
					'server'          => __( 'The server returned an error (HTTP 500). Look in wp-content/debug.log, then try again.', 'cokama-llms-txt' ),
					'sectionTitle'    => __( 'Section title', 'cokama-llms-txt' ),
					'source'          => __( 'Source', 'cokama-llms-txt' ),
					'fromPostType'    => __( 'From a post type', 'cokama-llms-txt' ),
					'manualLinks'     => __( 'Manual links', 'cokama-llms-txt' ),
					'postType'        => __( 'Post type', 'cokama-llms-txt' ),
					'addLink'         => __( 'Add link', 'cokama-llms-txt' ),
					'remove'          => __( 'Remove', 'cokama-llms-txt' ),
					'linkUrl'         => __( 'Link URL', 'cokama-llms-txt' ),
					'linkTitle'       => __( 'Link title', 'cokama-llms-txt' ),
					'linkDescription' => __( 'Link description', 'cokama-llms-txt' ),
					'moveSectionUp'   => __( 'Move section up', 'cokama-llms-txt' ),
					'moveSectionDown' => __( 'Move section down', 'cokama-llms-txt' ),
					'moveLinkUp'      => __( 'Move link up', 'cokama-llms-txt' ),
					'moveLinkDown'    => __( 'Move link down', 'cokama-llms-txt' ),
					'sectionDefault'  => __( 'Section', 'cokama-llms-txt' ),
				),
			)
		);
		wp_enqueue_style(
			'cokama-ll-admin',
			COKAMA_LL_URL . 'assets/css/admin.css',
			array( 'cokama_ll-iwt-core' ),
			COKAMA_LL_VERSION
		);
	}
}
