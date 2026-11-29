<?php
/**
 * Uninstall cleanup for iWorks.ie llms.txt & AI Crawler Control.
 *
 * @package IWorksIE\LlmsTxt
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

wp_clear_scheduled_hook( 'iwiell_weekly' );

$iwiell_prefix = 'iwiell_';

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$iwiell_options = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
		$wpdb->esc_like( $iwiell_prefix ) . '%'
	)
);

if ( is_array( $iwiell_options ) ) {
	foreach ( $iwiell_options as $iwiell_option ) {
		delete_option( $iwiell_option );
	}
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$iwiell_transients = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_' . $iwiell_prefix ) . '%',
		$wpdb->esc_like( '_transient_timeout_' . $iwiell_prefix ) . '%'
	)
);

if ( is_array( $iwiell_transients ) ) {
	foreach ( $iwiell_transients as $iwiell_transient_option ) {
		if ( 0 === strpos( $iwiell_transient_option, '_transient_timeout_' ) ) {
			$iwiell_key = substr( $iwiell_transient_option, strlen( '_transient_timeout_' ) );
			delete_transient( $iwiell_key );
			continue;
		}
		if ( 0 === strpos( $iwiell_transient_option, '_transient_' ) ) {
			$iwiell_key = substr( $iwiell_transient_option, strlen( '_transient_' ) );
			delete_transient( $iwiell_key );
		}
	}
}

if ( is_multisite() ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
	$iwiell_site_options = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT meta_key FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s",
			$wpdb->esc_like( $iwiell_prefix ) . '%'
		)
	);
	if ( is_array( $iwiell_site_options ) ) {
		foreach ( $iwiell_site_options as $iwiell_site_option ) {
			delete_site_option( $iwiell_site_option );
		}
	}
}

flush_rewrite_rules( false );
