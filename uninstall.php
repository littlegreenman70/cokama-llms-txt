<?php
/**
 * Uninstall cleanup for Cokama llms.txt & AI Crawler Control.
 *
 * @package Cokama\LlmsTxt
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$cokama_ll_installer = __DIR__ . '/src/Support/Installer.php';
if ( is_readable( $cokama_ll_installer ) ) {
	require_once $cokama_ll_installer;
	if ( class_exists( '\Cokama\LlmsTxt\Support\Installer' ) ) {
		\Cokama\LlmsTxt\Support\Installer::uninstall();
	}
}
