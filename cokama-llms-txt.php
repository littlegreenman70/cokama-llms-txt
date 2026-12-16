<?php
/**
 * Plugin Name:       Cokama llms.txt
 * Plugin URI:        https://cokama.com/plugins/llms-txt/
 * Description:       Serves an /llms.txt file for AI tools and lets you choose which AI crawlers robots.txt allows.
 * Version:           1.2.22
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            iWorks Ireland
 * Author URI:        https://cokama.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cokama-llms-txt
 * Domain Path:       /languages
 *
 * @package Cokama\LlmsTxt
 */

defined( 'ABSPATH' ) || exit;

define( 'COKAMA_LL_VERSION', '1.2.22' );
define( 'COKAMA_LL_FILE', __FILE__ );
define( 'COKAMA_LL_PATH', plugin_dir_path( __FILE__ ) );
define( 'COKAMA_LL_URL', plugin_dir_url( __FILE__ ) );
define( 'COKAMA_LL_MIN_PHP', '7.4' );
define( 'COKAMA_LL_MIN_WP', '6.5' );

/**
 * Admin notice when requirements are not met.
 *
 * @param string $message Notice text.
 * @return void
 */
function cokama_ll_requirements_notice( $message ) {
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
function cokama_ll_missing_vendor_message() {
	return __( 'Cokama llms.txt & AI Crawler Control is missing its vendor-prefixed library. Run composer install, or install the release zip from cokama.com.', 'cokama-llms-txt' );
}

if ( version_compare( PHP_VERSION, COKAMA_LL_MIN_PHP, '<' ) ) {
	cokama_ll_requirements_notice(
		sprintf(
			/* translators: 1: required PHP version, 2: current PHP version */
			__( 'Cokama llms.txt & AI Crawler Control requires PHP %1$s or higher. This site is running PHP %2$s.', 'cokama-llms-txt' ),
			COKAMA_LL_MIN_PHP,
			PHP_VERSION
		)
	);
	return;
}

global $wp_version;
if ( isset( $wp_version ) && version_compare( $wp_version, COKAMA_LL_MIN_WP, '<' ) ) {
	cokama_ll_requirements_notice(
		sprintf(
			/* translators: 1: required WordPress version, 2: current WordPress version */
			__( 'Cokama llms.txt & AI Crawler Control requires WordPress %1$s or higher. This site is running WordPress %2$s.', 'cokama-llms-txt' ),
			COKAMA_LL_MIN_WP,
			$wp_version
		)
	);
	return;
}

$cokama_ll_prefixed = COKAMA_LL_PATH . 'vendor-prefixed/autoload.php';
if ( ! is_readable( $cokama_ll_prefixed ) ) {
	cokama_ll_requirements_notice( cokama_ll_missing_vendor_message() );
	return;
}
require_once $cokama_ll_prefixed;

$cokama_ll_autoload = COKAMA_LL_PATH . 'vendor/autoload.php';
if ( is_readable( $cokama_ll_autoload ) ) {
	require_once $cokama_ll_autoload;
} else {
	spl_autoload_register(
		static function ( $class_name ) {
			$prefix = 'Cokama\\LlmsTxt\\';
			if ( 0 !== strpos( $class_name, $prefix ) ) {
				return;
			}
			$relative = substr( $class_name, strlen( $prefix ) );
			$file     = COKAMA_LL_PATH . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
		}
	);
}

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( '\Cokama\LlmsTxt\Vendor\Cokama\Core\Core' ) ) {
			cokama_ll_requirements_notice(
				__( 'Cokama llms.txt & AI Crawler Control could not load its shared tools library.', 'cokama-llms-txt' )
			);
			return;
		}
		add_action(
			'init',
			static function () {
				\Cokama\LlmsTxt\Plugin::instance()->boot();
			},
			5
		);
	},
	5
);

register_activation_hook(
	__FILE__,
	static function ( $network_wide ) {
		$prefixed = COKAMA_LL_PATH . 'vendor-prefixed/autoload.php';
		if ( ! is_readable( $prefixed ) ) {
			cokama_ll_requirements_notice( cokama_ll_missing_vendor_message() );
			return;
		}
		require_once $prefixed;
		$cokama_ll_autoload = COKAMA_LL_PATH . 'vendor/autoload.php';
		if ( is_readable( $cokama_ll_autoload ) ) {
			require_once $cokama_ll_autoload;
		}
		\Cokama\LlmsTxt\Support\Installer::activate( (bool) $network_wide );
	}
);

register_deactivation_hook(
	__FILE__,
	static function ( $network_wide ) {
		if ( ! class_exists( '\Cokama\LlmsTxt\Support\Installer' ) ) {
			return;
		}
		\Cokama\LlmsTxt\Support\Installer::deactivate( (bool) $network_wide );
	}
);

add_action(
	'wp_initialize_site',
	static function ( $site ) {
		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( is_plugin_active_for_network( plugin_basename( COKAMA_LL_FILE ) ) ) {
			\Cokama\LlmsTxt\Support\Installer::activate_new_site( $site );
		}
	}
);
