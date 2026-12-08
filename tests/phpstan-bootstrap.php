<?php
/**
 * PHPStan bootstrap stubs.
 *
 * @package Cokama\LlmsTxt
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/wordpress/' );
}
if ( ! defined( 'COKAMA_LL_VERSION' ) ) {
	define( 'COKAMA_LL_VERSION', '1.2.21' );
}
if ( ! defined( 'COKAMA_LL_FILE' ) ) {
	define( 'COKAMA_LL_FILE', '/tmp/cokama-llms-txt/cokama-llms-txt.php' );
}
if ( ! defined( 'COKAMA_LL_PATH' ) ) {
	define( 'COKAMA_LL_PATH', '/tmp/cokama-llms-txt/' );
}
if ( ! defined( 'COKAMA_LL_URL' ) ) {
	define( 'COKAMA_LL_URL', 'https://example.com/wp-content/plugins/cokama-llms-txt/' );
}
if ( ! defined( 'COKAMA_LL_MIN_PHP' ) ) {
	define( 'COKAMA_LL_MIN_PHP', '7.4' );
}
if ( ! defined( 'COKAMA_LL_MIN_WP' ) ) {
	define( 'COKAMA_LL_MIN_WP', '6.5' );
}

if ( ! class_exists( '\Cokama\LlmsTxt\Vendor\Cokama\Core\Core' ) && is_readable( dirname( __DIR__ ) . '/vendor-prefixed/autoload.php' ) ) {
	require_once dirname( __DIR__ ) . '/vendor-prefixed/autoload.php';
}
