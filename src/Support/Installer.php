<?php
/**
 * Activation, upgrade and uninstall for each site on a network.
 *
 * @package Cokama\LlmsTxt
 */

namespace Cokama\LlmsTxt\Support;

/**
 * Installs default settings and drops rewrite rules so WordPress rebuilds them.
 */
final class Installer {

	const OPTION_VERSION = 'cokama_ll_db_version';
	const VERSION        = '1.2.21';

	/**
	 * Run install on every site when network-activated.
	 *
	 * @param bool $network_wide Network activation.
	 * @return void
	 */
	public static function activate( $network_wide ) {
		if ( $network_wide && is_multisite() ) {
			foreach ( self::site_ids() as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::install_site();
				restore_current_blog();
			}
			return;
		}
		self::install_site();
	}

	/**
	 * Drop rewrite rules on every site when network-deactivated.
	 *
	 * @param bool $network_wide Network deactivation.
	 * @return void
	 */
	public static function deactivate( $network_wide ) {
		if ( $network_wide && is_multisite() ) {
			foreach ( self::site_ids() as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::deactivate_site();
				restore_current_blog();
			}
			return;
		}
		self::deactivate_site();
	}

	/**
	 * Install defaults on a newly created network site.
	 *
	 * @param mixed $site New site.
	 * @return void
	 */
	public static function activate_new_site( $site ) {
		$id = 0;
		if ( is_object( $site ) && isset( $site->blog_id ) ) {
			$id = (int) $site->blog_id;
		}
		if ( $id < 1 ) {
			return;
		}
		switch_to_blog( $id );
		self::install_site();
		restore_current_blog();
	}

	/**
	 * Upgrade stored settings when the plugin version has changed.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		Settings::defaults_if_missing();
		Settings::upgrade_stored();
		if ( (string) get_option( self::OPTION_VERSION, '' ) !== self::VERSION ) {
			self::install_site();
		}
	}

	/**
	 * Delete settings, version and transients on every site.
	 *
	 * @return void
	 */
	public static function uninstall() {
		if ( is_multisite() ) {
			foreach ( self::site_ids() as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::uninstall_site();
				restore_current_blog();
			}
			self::delete_network_options();
			return;
		}
		self::uninstall_site();
	}

	/**
	 * Write defaults, decode saved entities, and drop rewrite rules for this site.
	 *
	 * @return void
	 */
	private static function install_site() {
		Settings::defaults_if_missing();
		Settings::upgrade_stored();
		update_option( self::OPTION_VERSION, self::VERSION, false );
		Rewrite::register();
		self::drop_rewrite_option();
		Rewrite::clear_cache();
	}

	/**
	 * Delete rewrite_rules so the next request rebuilds them without this plugin.
	 *
	 * @return void
	 */
	private static function deactivate_site() {
		self::drop_rewrite_option();
		Rewrite::clear_cache();
	}

	/**
	 * Delete this plugin's options and transients for the current site.
	 *
	 * @return void
	 */
	private static function uninstall_site() {
		global $wpdb;
		delete_option( 'cokama_ll_settings' );
		delete_option( self::OPTION_VERSION );
		delete_transient( 'cokama_ll_llms_body' );
		$prefix  = 'cokama_ll_';
		$options = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( $prefix ) . '%'
			)
		);
		if ( is_array( $options ) ) {
			foreach ( $options as $option ) {
				delete_option( $option );
			}
		}
		$transients = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_' . $prefix ) . '%',
				$wpdb->esc_like( '_transient_timeout_' . $prefix ) . '%'
			)
		);
		if ( is_array( $transients ) ) {
			foreach ( $transients as $transient_option ) {
				if ( 0 === strpos( $transient_option, '_transient_timeout_' ) ) {
					delete_transient( substr( $transient_option, strlen( '_transient_timeout_' ) ) );
					continue;
				}
				if ( 0 === strpos( $transient_option, '_transient_' ) ) {
					delete_transient( substr( $transient_option, strlen( '_transient_' ) ) );
				}
			}
		}
		self::drop_rewrite_option();
	}

	/**
	 * Delete network-wide sitemeta for this plugin.
	 *
	 * @return void
	 */
	private static function delete_network_options() {
		global $wpdb;
		if ( ! is_multisite() ) {
			return;
		}
		$prefix       = 'cokama_ll_';
		$site_options = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT meta_key FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s",
				$wpdb->esc_like( $prefix ) . '%'
			)
		);
		if ( ! is_array( $site_options ) ) {
			return;
		}
		foreach ( $site_options as $site_option ) {
			delete_site_option( $site_option );
		}
	}

	/**
	 * Site IDs for every blog on the network, with no cap.
	 *
	 * @return array<int,int>
	 */
	private static function site_ids() {
		$sites = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);
		return is_array( $sites ) ? $sites : array();
	}

	/**
	 * Delete the rewrite_rules option so WordPress rebuilds it on the next request.
	 *
	 * @return void
	 */
	private static function drop_rewrite_option() {
		delete_option( 'rewrite_rules' );
	}
}
