<?php
/**
 * The font sizes of theme.json that grow with the screen, as WordPress prints them.
 *
 * A size with `fluid: { min, max }`, or a plain size over 14px, becomes a clamp()
 * that WordPress works out between the two widths of settings.typography.fluid. The
 * strings below are today's. Other suites check rules and pass with any readable size.
 *
 * A red line here means a size changed. When that is wanted, put the string that the
 * line prints in the list. tests/look-of-today.php holds other values of the look.
 *
 * The code that works them out is WordPress's own: fixtures/core-block-supports-
 * typography-7.2.php is a verbatim copy of wp-includes/block-supports/typography.php
 * from WordPress 7.2.0, behind the stubs it needs. Refresh it from a download:
 *   cp <wp>/wp-includes/block-supports/typography.php \
 *      tests/fixtures/core-block-supports-typography-<ver>.php
 * and point CORE_TYPOGRAPHY at it.
 *
 * Run: php tests/fluid-type-presets.php
 *
 * @since theme v13.4.1
 */

if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) {
	http_response_code( 404 );
	exit;
}

const CORE_TYPOGRAPHY = __DIR__ . '/fixtures/core-block-supports-typography-7.2.php';

$pass = 0;
$fail = 0;
function ok( $cond, $label ) {
	global $pass, $fail;
	if ( $cond ) {
		++$pass;
		echo "PASS: $label\n";
	} else {
		++$fail;
		echo "  FAIL: $label\n";
	}
}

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

require CORE_TYPOGRAPHY;
ok( function_exists( 'wp_get_typography_font_size_value' ), 'core fixture loaded: wp_get_typography_font_size_value() is core 7.2, not a twin' );

$theme_root = realpath( __DIR__ . '/..' );
$theme      = json_decode( (string) file_get_contents( "$theme_root/theme.json" ), true );
ok( is_array( $theme ), 'theme.json parses' );

$sizes = array();
foreach ( $theme['settings']['typography']['fontSizes'] ?? array() as $fs ) {
	$sizes[ $fs['slug'] ] = $fs;
}

// The widths are written out, so the sizes do not follow the width of the page.
$fluid = $theme['settings']['typography']['fluid'] ?? null;
ok( isset( $fluid['minViewportWidth'], $fluid['maxViewportWidth'] ), 'settings.typography.fluid names both widths' );
$GLOBALS['snt_fluid_settings'] = array(
	'typography' => array( 'fluid' => $fluid ),
	'layout'     => $theme['settings']['layout'] ?? array(),
);

$today = array(
	'medium'     => 'clamp(0.875rem, 0.875rem + ((1vw - 0.2rem) * 0.556), 1.25rem)',
	'large'      => 'clamp(1.378rem, 1.378rem + ((1vw - 0.2rem) * 1.292), 2.25rem)',
	'x-large'    => 'clamp(1.563rem, 1.563rem + ((1vw - 0.2rem) * 1.573), 2.625rem)',
	'xx-large'   => 'clamp(3rem, 3rem + ((1vw - 0.2rem) * 4.444), 6rem)',
	'xxx-large'  => 'clamp(4rem, 4rem + ((1vw - 0.2rem) * 7.407), 9rem)',
	'prose'      => 'clamp(0.875rem, 0.875rem + ((1vw - 0.2rem) * 0.185), 1rem)',
	'prose-lg'   => 'clamp(0.875rem, 0.875rem + ((1vw - 0.2rem) * 0.407), 1.15rem)',
	'caption'    => 'clamp(0.875rem, 0.875rem + ((1vw - 0.2rem) * 0.037), 0.9rem)',
	'nav'        => 'clamp(0.875rem, 0.875rem + ((1vw - 0.2rem) * 0.37), 1.125rem)',
	'display-sm' => 'clamp(1.8rem, 1.8rem + ((1vw - 0.2rem) * 1.037), 2.5rem)',
	'display-md' => 'clamp(2rem, 2rem + ((1vw - 0.2rem) * 1.185), 2.8rem)',
	'display-lg' => 'clamp(2.5rem, 2.5rem + ((1vw - 0.2rem) * 3.704), 5rem)',
);
foreach ( $today as $slug => $expected ) {
	$got = isset( $sizes[ $slug ] ) ? wp_get_typography_font_size_value( $sizes[ $slug ] ) : null;
	ok( $got === $expected, "$slug is $expected" . ( $got === $expected ? '' : ', theme.json gives ' . var_export( $got, true ) . '. A wanted change of the look belongs in this file too' ) );
}
ok( wp_get_typography_font_size_value( array( 'size' => '1rem', 'fluid' => false ) ) === '1rem', 'a size with fluid:false comes back as it is written' );
ok( wp_get_typography_font_size_value( array( 'size' => 'clamp(2rem, 4vw, 2.8rem)' ) ) === 'clamp(2rem, 4vw, 2.8rem)', 'a size that is a clamp() comes back as it is written' );

echo "\n$pass passed, $fail failed\n";
exit( $fail > 0 ? 1 : 0 );
