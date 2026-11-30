<?php
/**
 * Uninstall cleanup for iWorks.ie llms.txt & AI Crawler Control.
 *
 * @package IWorksIE\LlmsTxt
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$iwiell_installer = __DIR__ . '/src/Support/Installer.php';
if ( is_readable( $iwiell_installer ) ) {
	require_once $iwiell_installer;
	if ( class_exists( '\IWorksIE\LlmsTxt\Support\Installer' ) ) {
		\IWorksIE\LlmsTxt\Support\Installer::uninstall();
	}
}
