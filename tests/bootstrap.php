<?php
/**
 * PHPUnit bootstrap.
 *
 * @package IWorksIE\LlmsTxt
 */

$iwiell_root = dirname( __DIR__ );

require_once $iwiell_root . '/vendor/autoload.php';

$iwiell_prefixed = $iwiell_root . '/vendor-prefixed/autoload.php';
if ( is_readable( $iwiell_prefixed ) ) {
	require_once $iwiell_prefixed;
}

$iwiell_suite = getenv( 'IWIELL_TESTSUITE' );
if ( ! $iwiell_suite ) {
	$iwiell_suite = 'unit';
}

if ( 'unit' === $iwiell_suite && ! function_exists( '__' ) ) {
	/**
	 * @param string      $text   Text.
	 * @param string|null $domain Domain.
	 * @return string
	 */
	function __( $text, $domain = null ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.domainFound
		return $text;
	}
}

if ( 'integration' === $iwiell_suite ) {
	$iwiell_wp_tests = getenv( 'WP_TESTS_DIR' );
	if ( ! $iwiell_wp_tests ) {
		$iwiell_wp_tests = $iwiell_root . '/tests/wordpress/wordpress-tests-lib';
	}
	if ( ! is_readable( $iwiell_wp_tests . '/includes/functions.php' ) ) {
		fwrite( STDERR, "WP test suite not found at {$iwiell_wp_tests}. Run bin/install-wp-tests.sh first.\n" );
		exit( 1 );
	}
	require_once $iwiell_wp_tests . '/includes/functions.php';

	tests_add_filter(
		'muplugins_loaded',
		static function () use ( $iwiell_root ) {
			$plugin = $iwiell_root . '/iworksie-llms-txt.php';
			if ( is_readable( $plugin ) ) {
				require $plugin;
				add_action(
					'init',
					static function () {
						\IWorksIE\LlmsTxt\Plugin::instance()->boot();
					},
					5
				);
			}
		}
	);

	require_once $iwiell_wp_tests . '/includes/bootstrap.php';
}
