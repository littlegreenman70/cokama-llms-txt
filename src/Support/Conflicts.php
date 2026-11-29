<?php
/**
 * Conflict detection (LT4). Default: do not serve a second llms.txt.
 *
 * @package IWorksIE\LlmsTxt
 */

namespace IWorksIE\LlmsTxt\Support;

/**
 * Conflicts.
 */
final class Conflicts {

	/**
	 * @return array<int,array{id:string,message:string,blocks:bool}>
	 */
	public static function all() {
		$out = array();
		if ( self::physical_llms() ) {
			$out[] = array(
				'id'      => 'physical_llms',
				'message' => __( 'A physical llms.txt file exists in the site root. WordPress filters cannot change a file on disk, so this plugin will not serve a second one unless you turn on “Use iWorks.ie\'s instead” after removing or renaming that file.', 'iworksie-llms-txt' ),
				'blocks'  => true,
			);
		}
		if ( self::physical_robots() ) {
			$out[] = array(
				'id'      => 'physical_robots',
				'message' => __( 'A physical robots.txt file exists in the site root. WordPress cannot change that file. AI crawler rules from this plugin will not appear in it.', 'iworksie-llms-txt' ),
				'blocks'  => false,
			);
		}
		if ( self::plain_permalinks() ) {
			$out[] = array(
				'id'      => 'plain',
				'message' => __( 'Permalinks are set to Plain. /llms.txt cannot be served through a rewrite rule until you choose a different permalink structure.', 'iworksie-llms-txt' ),
				'blocks'  => true,
			);
		}
		$other = self::other_plugin();
		if ( '' !== $other ) {
			$out[] = array(
				'id'      => 'other_plugin',
				'message' => sprintf(
					/* translators: %s: plugin name */
					__( '%s already serves llms.txt. This plugin will not serve a second copy unless you tick “Use iWorks.ie\'s instead”.', 'iworksie-llms-txt' ),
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
	 * @param array<string,mixed> $settings Settings.
	 * @return bool
	 */
	public static function should_serve( $settings ) {
		$override = ! empty( $settings['use_iworks_llms'] );
		foreach ( self::all() as $row ) {
			if ( ! empty( $row['blocks'] ) && ! $override ) {
				return false;
			}
			if ( 'plain' === $row['id'] ) {
				return false;
			}
			if ( 'physical_llms' === $row['id'] ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * @return bool
	 */
	public static function physical_llms() {
		return is_readable( ABSPATH . 'llms.txt' );
	}

	/**
	 * @return bool
	 */
	public static function physical_robots() {
		return is_readable( ABSPATH . 'robots.txt' );
	}

	/**
	 * @return bool
	 */
	public static function plain_permalinks() {
		$struct = (string) get_option( 'permalink_structure', '' );
		return ( '' === $struct );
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
		return '';
	}
}
