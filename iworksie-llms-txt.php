<?php
/**
 * Plugin Name:       iWorks.ie llms.txt & AI Crawler Control
 * Plugin URI:        https://iworks.ie/wp-tools/llms-txt/
 * Description:       Serves an /llms.txt file for AI tools and lets you choose which AI crawlers robots.txt allows.
 * Version:           1.2.19
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            iWorks.ie
 * Author URI:        https://iworks.ie/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       iworksie-llms-txt
 * Domain Path:       /languages
 *
 * @package IWorksIE\LlmsTxt
 */

defined( 'ABSPATH' ) || exit;

define( 'IWIELL_VERSION', '1.2.19' );
define( 'IWIELL_FILE', __FILE__ );
define( 'IWIELL_PATH', plugin_dir_path( __FILE__ ) );
define( 'IWIELL_URL', plugin_dir_url( __FILE__ ) );
define( 'IWIELL_MIN_PHP', '7.4' );
define( 'IWIELL_MIN_WP', '6.5' );

/**
 * Admin notice when requirements are not met.
 *
 * @param string $message Notice text.
 * @return void
 */
function iwiell_requirements_notice( $message ) {
	add_action(
		'admin_notices',
		static function () use ( $message ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $message ) . '</p></div>';
		}
	);
}

/**
 * Missing vendor-prefixed library message.
 *
 * @return string
 */
function iwiell_missing_vendor_message() {
	return __( 'iWorks.ie llms.txt & AI Crawler Control is missing its vendor-prefixed library. Run composer install, or install the release zip from iworks.ie.', 'iworksie-llms-txt' );
}

if ( version_compare( PHP_VERSION, IWIELL_MIN_PHP, '<' ) ) {
	iwiell_requirements_notice(
		sprintf(
			/* translators: 1: required PHP version, 2: current PHP version */
			__( 'iWorks.ie llms.txt & AI Crawler Control requires PHP %1$s or higher. This site is running PHP %2$s.', 'iworksie-llms-txt' ),
			IWIELL_MIN_PHP,
			PHP_VERSION
		)
	);
	return;
}

global $wp_version;
if ( isset( $wp_version ) && version_compare( $wp_version, IWIELL_MIN_WP, '<' ) ) {
	iwiell_requirements_notice(
		sprintf(
			/* translators: 1: required WordPress version, 2: current WordPress version */
			__( 'iWorks.ie llms.txt & AI Crawler Control requires WordPress %1$s or higher. This site is running WordPress %2$s.', 'iworksie-llms-txt' ),
			IWIELL_MIN_WP,
			$wp_version
		)
	);
	return;
}

$iwiell_prefixed = IWIELL_PATH . 'vendor-prefixed/autoload.php';
if ( ! is_readable( $iwiell_prefixed ) ) {
	iwiell_requirements_notice( iwiell_missing_vendor_message() );
	return;
}
require_once $iwiell_prefixed;

$iwiell_autoload = IWIELL_PATH . 'vendor/autoload.php';
if ( is_readable( $iwiell_autoload ) ) {
	require_once $iwiell_autoload;
} else {
	spl_autoload_register(
		static function ( $class_name ) {
			$prefix = 'IWorksIE\\LlmsTxt\\';
			if ( 0 !== strpos( $class_name, $prefix ) ) {
				return;
			}
			$relative = substr( $class_name, strlen( $prefix ) );
			$file     = IWIELL_PATH . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
		}
	);
}

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( '\IWorksIE\LlmsTxt\Vendor\IWorksIE\Core\Core' ) ) {
			iwiell_requirements_notice(
				__( 'iWorks.ie llms.txt & AI Crawler Control could not load its shared tools library.', 'iworksie-llms-txt' )
			);
			return;
		}
		add_action(
			'init',
			static function () {
				\IWorksIE\LlmsTxt\Plugin::instance()->boot();
			},
			5
		);
	},
	5
);

register_activation_hook(
	__FILE__,
	static function ( $network_wide ) {
		$prefixed = IWIELL_PATH . 'vendor-prefixed/autoload.php';
		if ( ! is_readable( $prefixed ) ) {
			iwiell_requirements_notice( iwiell_missing_vendor_message() );
			return;
		}
		require_once $prefixed;
		$iwiell_autoload = IWIELL_PATH . 'vendor/autoload.php';
		if ( is_readable( $iwiell_autoload ) ) {
			require_once $iwiell_autoload;
		}
		\IWorksIE\LlmsTxt\Support\Installer::activate( (bool) $network_wide );
	}
);

register_deactivation_hook(
	__FILE__,
	static function ( $network_wide ) {
		if ( ! class_exists( '\IWorksIE\LlmsTxt\Support\Installer' ) ) {
			return;
		}
		\IWorksIE\LlmsTxt\Support\Installer::deactivate( (bool) $network_wide );
	}
);

add_action(
	'wp_initialize_site',
	static function ( $site ) {
		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( is_plugin_active_for_network( plugin_basename( IWIELL_FILE ) ) ) {
			\IWorksIE\LlmsTxt\Support\Installer::activate_new_site( $site );
		}
	}
);
