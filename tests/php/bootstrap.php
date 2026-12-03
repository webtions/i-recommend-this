<?php
/**
 * PHPUnit bootstrap for I Recommend This.
 *
 * Needs the WordPress test library. Install it with bin/install-wp-tests.sh,
 * then point WP_TESTS_DIR at it (defaults to the system temp directory).
 *
 * @package IRecommendThis
 */

$_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $_tests_dir ) {
	$_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

// Forward a custom polyfills path if one was given, otherwise use the Composer one.
$_polyfills_path = getenv( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' );
if ( false !== $_polyfills_path ) {
	define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $_polyfills_path );
} else {
	define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__, 2 ) . '/vendor/yoast/phpunit-polyfills' );
}

if ( ! file_exists( "{$_tests_dir}/includes/functions.php" ) ) {
	echo "Could not find {$_tests_dir}/includes/functions.php. Run bin/install-wp-tests.sh first." . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput
	exit( 1 );
}

// Give access to tests_add_filter().
require_once "{$_tests_dir}/includes/functions.php";

/**
 * Load the real plugin and run its activation (creates the votes table).
 */
function irt_tests_load_plugin() {
	// The WP installer also loads mu-plugins before the database exists; skip it there.
	if ( function_exists( 'wp_installing' ) && wp_installing() ) {
		return;
	}

	require dirname( __DIR__, 2 ) . '/i-recommend-this.php';

	global $themeist_i_recommend_this;
	$themeist_i_recommend_this->activate( false );
}
tests_add_filter( 'muplugins_loaded', 'irt_tests_load_plugin' );

require "{$_tests_dir}/includes/bootstrap.php";

require_once __DIR__ . '/class-irt-test-case.php';
