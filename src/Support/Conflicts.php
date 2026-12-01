<?php
/**
 * Detect other llms.txt providers and physical files so this plugin does not serve a second copy.
 *
 * @package Cokama\LlmsTxt
 */

namespace Cokama\LlmsTxt\Support;

/**
 * Conflict detection for /llms.txt and robots.txt.
 */
final class Conflicts {

	/**
	 * All current conflicts.
	 *
	 * @return array<int,array{id:string,message:string,blocks:bool}>
	 */
	public static function all() {
		$out = array();
		if ( self::physical_llms() ) {
			$out[] = array(
				'id'      => 'physical_llms',
				'message' => __( 'A physical llms.txt file exists in the site root. WordPress filters cannot change a file on disk, so this plugin will not serve a second one unless you turn on “Use Cokama\'s instead” after removing or renaming that file.', 'cokama-llms-txt' ),
				'blocks'  => true,
			);
		}
		if ( self::physical_robots() ) {
			$out[] = array(
				'id'      => 'physical_robots',
				'message' => __( 'A physical robots.txt file exists in the site root. WordPress cannot change that file. AI crawler rules from this plugin will not appear in it.', 'cokama-llms-txt' ),
				'blocks'  => false,
			);
		}
		if ( self::plain_permalinks() ) {
			$out[] = array(
				'id'      => 'plain',
				'message' => __( 'Permalinks are set to Plain. /llms.txt cannot be served through a rewrite rule until you choose a different permalink structure.', 'cokama-llms-txt' ),
				'blocks'  => true,
			);
		}
		if ( self::home_in_subdirectory() ) {
			$out[] = array(
				'id'      => 'subdirectory',
				'message' => __( 'This site’s home URL is in a subdirectory. Crawlers only read /llms.txt and /robots.txt at the domain root, so these rules will not be seen.', 'cokama-llms-txt' ),
				'blocks'  => false,
			);
		}
		$other = self::other_plugin();
		if ( '' !== $other ) {
			$out[] = array(
				'id'      => 'other_plugin',
				'message' => sprintf(
					/* translators: %s: plugin name */
					__( '%s already serves llms.txt. This plugin will not serve a second copy unless you tick “Use Cokama\'s instead”.', 'cokama-llms-txt' ),
					$other
				),
				'blocks'  => true,
			);
		}
		return $out;
	}

	/**
	 * Whether this plugin should serve /llms.txt.
	 *
	 * Physical files and Plain permalinks always win. “Use Cokama's instead” overrides other plugins.
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @return bool
	 */
	public static function should_serve( $settings ) {
		$override = ! empty( $settings['use_cokama_llms'] );
		foreach ( self::all() as $row ) {
			if ( 'plain' === $row['id'] || 'physical_llms' === $row['id'] ) {
				return false;
			}
			if ( ! empty( $row['blocks'] ) && ! $override ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Whether a physical llms.txt exists at the home path.
	 *
	 * @return bool
	 */
	public static function physical_llms() {
		return is_readable( self::home_path() . 'llms.txt' );
	}

	/**
	 * Whether a physical robots.txt exists at the home path.
	 *
	 * @return bool
	 */
	public static function physical_robots() {
		return is_readable( self::home_path() . 'robots.txt' );
	}

	/**
	 * Whether permalinks are Plain.
	 *
	 * @return bool
	 */
	public static function plain_permalinks() {
		$struct = (string) get_option( 'permalink_structure', '' );
		return ( '' === $struct );
	}

	/**
	 * Whether home_url() includes a subdirectory path.
	 *
	 * @return bool
	 */
	public static function home_in_subdirectory() {
		$path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( ! is_string( $path ) || '' === $path || '/' === $path ) {
			return false;
		}
		return true;
	}

	/**
	 * Name of another plugin already serving llms.txt, or empty.
	 *
	 * @return string
	 */
	public static function other_plugin() {
		if ( defined( 'WPSEO_VERSION' ) ) {
			$wpseo = get_option( 'wpseo', array() );
			if ( is_array( $wpseo ) && ! empty( $wpseo['enable_llms_txt'] ) ) {
				return 'Yoast SEO';
			}
		}
		if ( defined( 'RANK_MATH_VERSION' ) ) {
			$modules = get_option( 'rank_math_modules', array() );
			if ( is_array( $modules ) && ( in_array( 'llms-txt', $modules, true ) || in_array( 'llms', $modules, true ) ) ) {
				return 'Rank Math';
			}
		}
		if ( defined( 'AIOSEO_VERSION' ) && self::aioseo_llms_enabled() ) {
			return 'All in One SEO';
		}
		if ( defined( 'SEOPRESS_VERSION' ) && self::seopress_llms_enabled() ) {
			return 'SEOPress';
		}
		if ( self::plugin_is_active( 'website-llms-txt/website-llms-txt.php' ) || self::plugin_is_active( 'llms-txt/llms-txt.php' ) ) {
			return 'Website LLMs.txt';
		}
		return '';
	}

	/**
	 * Filesystem path that corresponds to the site home URL.
	 *
	 * @return string
	 */
	private static function home_path() {
		if ( ! function_exists( 'get_home_path' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$path = get_home_path();
		return is_string( $path ) ? $path : ABSPATH;
	}

	/**
	 * Whether All in One SEO is serving llms.txt.
	 *
	 * @return bool
	 */
	private static function aioseo_llms_enabled() {
		$raw = get_option( 'aioseo_options', '' );
		if ( is_string( $raw ) && '' !== $raw ) {
			$opts = json_decode( $raw, true );
		} elseif ( is_array( $raw ) ) {
			$opts = $raw;
		} else {
			$opts = array();
		}
		if ( ! is_array( $opts ) ) {
			return false;
		}
		return ! empty( $opts['sitemap']['llms']['enable'] );
	}

	/**
	 * Whether SEOPress is serving llms.txt.
	 *
	 * @return bool
	 */
	private static function seopress_llms_enabled() {
		$toggle = get_option( 'seopress_toggle', array() );
		if ( is_array( $toggle ) && ! empty( $toggle['toggle-llms'] ) ) {
			return true;
		}
		$pro = get_option( 'seopress_pro_option_name', array() );
		if ( is_array( $pro ) ) {
			foreach ( array( 'seopress_llms_enable', 'seopress_llms_txt_enable', 'seopress_llms' ) as $key ) {
				if ( ! empty( $pro[ $key ] ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Whether a plugin file is active.
	 *
	 * @param string $file Plugin basename.
	 * @return bool
	 */
	private static function plugin_is_active( $file ) {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		return is_plugin_active( $file );
	}
}
