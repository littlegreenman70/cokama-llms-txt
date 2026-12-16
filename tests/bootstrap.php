<?php
/**
 * PHPUnit bootstrap.
 *
 * @package Cokama\LlmsTxt
 */

$cokama_ll_root = dirname( __DIR__ );

require_once $cokama_ll_root . '/vendor/autoload.php';

$cokama_ll_prefixed = $cokama_ll_root . '/vendor-prefixed/autoload.php';
if ( is_readable( $cokama_ll_prefixed ) ) {
	require_once $cokama_ll_prefixed;
}

$cokama_ll_suite = getenv( 'COKAMA_LL_TESTSUITE' );
if ( ! $cokama_ll_suite ) {
	$cokama_ll_suite = 'unit';
}

if ( 'unit' === $cokama_ll_suite && ! function_exists( '__' ) ) {
	/**
	 * @param string      $text   Text.
	 * @param string|null $domain Domain.
	 * @return string
	 */
	function __( $text, $domain = null ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.domainFound
		return $text;
	}
}

if ( 'integration' === $cokama_ll_suite ) {
	$cokama_ll_wp_tests = getenv( 'WP_TESTS_DIR' );
	if ( ! $cokama_ll_wp_tests ) {
		$cokama_ll_wp_tests = $cokama_ll_root . '/tests/wordpress/wordpress-tests-lib';
	}
	if ( ! is_readable( $cokama_ll_wp_tests . '/includes/functions.php' ) ) {
		fwrite( STDERR, "WP test suite not found at {$cokama_ll_wp_tests}. Run bin/install-wp-tests.sh first.\n" );
		exit( 1 );
	}
	require_once $cokama_ll_wp_tests . '/includes/functions.php';

	tests_add_filter(
		'muplugins_loaded',
		static function () use ( $cokama_ll_root ) {
			$plugin = $cokama_ll_root . '/cokama-llms-txt.php';
			if ( is_readable( $plugin ) ) {
				require $plugin;
				add_action(
					'init',
					static function () {
						\Cokama\LlmsTxt\Plugin::instance()->boot();
					},
					5
				);
			}
		}
	);

	require_once $cokama_ll_wp_tests . '/includes/bootstrap.php';
}
