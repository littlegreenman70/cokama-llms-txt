<?php
/**
 * PHPStan bootstrap stubs.
 *
 * @package IWorksIE\LlmsTxt
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/wordpress/' );
}
if ( ! defined( 'IWIELL_VERSION' ) ) {
	define( 'IWIELL_VERSION', '1.2.19' );
}
if ( ! defined( 'IWIELL_FILE' ) ) {
	define( 'IWIELL_FILE', '/tmp/iworksie-llms-txt/iworksie-llms-txt.php' );
}
if ( ! defined( 'IWIELL_PATH' ) ) {
	define( 'IWIELL_PATH', '/tmp/iworksie-llms-txt/' );
}
if ( ! defined( 'IWIELL_URL' ) ) {
	define( 'IWIELL_URL', 'https://example.com/wp-content/plugins/iworksie-llms-txt/' );
}
if ( ! defined( 'IWIELL_MIN_PHP' ) ) {
	define( 'IWIELL_MIN_PHP', '7.4' );
}
if ( ! defined( 'IWIELL_MIN_WP' ) ) {
	define( 'IWIELL_MIN_WP', '6.5' );
}

if ( ! class_exists( '\IWorksIE\LlmsTxt\Vendor\IWorksIE\Core\Core' ) && is_readable( dirname( __DIR__ ) . '/vendor-prefixed/autoload.php' ) ) {
	require_once dirname( __DIR__ ) . '/vendor-prefixed/autoload.php';
}
