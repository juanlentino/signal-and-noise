<?php
/**
 * wp_get_typography_font_size_value() of WordPress itself, for the suites that need a
 * font size as it is printed. A verbatim copy of wp-includes/block-supports/typography.php
 * from WordPress 7.2.0, behind the stubs it needs. Refresh it from a download:
 *   cp <wp>/wp-includes/block-supports/typography.php \
 *      tests/fixtures/core-block-supports-typography-<ver>.php
 * and name the new file in the last line.
 */

// What core's file needs at load (the block-support registration at its
// foot) and at call. wp_get_global_settings() hands back whatever the test
// sets, so the pair under test is exactly what production would read.
class WP_Block_Supports {
	public static function get_instance() {
		return new self();
	}
	public function register() {}
}
function wp_parse_args( $args, $defaults = array() ) {
	return array_merge( (array) $defaults, (array) $args );
}
function __( $text ) {
	return $text;
}
function _deprecated_argument() {}
function _doing_it_wrong() {}
if ( ! function_exists( 'clamp' ) ) {
	// wp-includes/compat.php polyfills this on PHP without a native clamp().
	function clamp( $value, $min, $max ) {
		return max( $min, min( $max, $value ) );
	}
}
$GLOBALS['snt_fluid_settings'] = array();
function wp_get_global_settings( $path = array(), $context = array() ) {
	return $GLOBALS['snt_fluid_settings'];
}

require dirname( __DIR__ ) . '/fixtures/core-block-supports-typography-7.2.php';
