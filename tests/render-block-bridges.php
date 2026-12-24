<?php
/**
 * The global render_block shortcode bridges are gone (#389).
 *
 * Eleven modules each kept `add_filter( 'render_block', ..., 10, 2 )` with no
 * block-name gate, re-resolving a [shortcode] token in every rendered block.
 * The template-path ones never found a token on the front end: core runs
 * do_shortcode() on a template's and a part's RAW markup before do_blocks()
 * (wp-includes/block-template.php get_the_block_template_html(),
 * wp-includes/blocks.php _wp_apply_block_content_filters()). The two
 * post-content ones ([sn_email], and [sn_build] while it existed) resolved
 * their token at the_content priority 9 (do_blocks) instead of 11
 * (do_shortcode), the same bytes two filters early. Since 13.1.0 the tokens
 * themselves left the templates for PHP-only blocks, and the footer year is a
 * signal-noise/site-field binding (tests/block-bindings.php pins its output).
 *
 * No global render_block filter is in inc/. The block-specific
 * render_block_core/* hooks are a different mechanism and stay.
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }
$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }
$root = dirname( __DIR__ );

$found = array();
foreach ( glob( $root . '/inc/*.php' ) as $f ) {
	if ( preg_match( "/add_filter\(\s*'render_block'\s*,/", (string) file_get_contents( $f ) ) ) {
		$found[] = basename( $f );
	}
}
sort( $found );
ok( array() === $found, 'inc/ holds no global render_block filter (found: ' . implode( ', ', $found ) . ')' );

// Control: the block-specific hooks are not in scope and are still there.
$specific = 0;
foreach ( glob( $root . '/inc/*.php' ) as $f ) {
	$specific += preg_match_all( "/add_filter\(\s*'render_block_core\//", (string) file_get_contents( $f ) );
}
ok( $specific >= 3, "the render_block_core/* hooks stay ($specific found; view transitions, the pillar eyebrow, the provenance brow)" );

// Template markup holds two shortcodes, both the plugin's: the reading path and
// the [sn_reading_time slug] eyebrows.
$tokens = array();
foreach ( array_merge( glob( $root . '/templates/*.html' ), glob( $root . '/parts/*.html' ), glob( $root . '/patterns/*.php' ) ) as $f ) {
	if ( preg_match_all( '/\[(sn_[a-z0-9_]+|current_year)\b/', (string) file_get_contents( $f ), $m ) ) {
		foreach ( $m[1] as $t ) { $tokens[ $t ] = true; }
	}
}
$tokens = array_keys( $tokens ); sort( $tokens );
ok( array( 'sn_reading_path', 'sn_reading_time' ) === $tokens, 'template markup carries only the plugin\'s reading path and reading-time eyebrow (found: ' . implode( ', ', $tokens ) . ')' );

// The template names the slot in one place, its block, where core resolves it.
$single = (string) file_get_contents( $root . '/templates/single.html' );
ok( 1 === substr_count( $single, '[sn_reading_path]' ) && 1 === preg_match( '~<!-- wp:shortcode -->\s*\[sn_reading_path\]\s*<!-- /wp:shortcode -->~', $single ), 'single.html writes [sn_reading_path] once, in its shortcode block' );

// Without the plugin the slot is empty: the theme registers an empty shortcode
// of that name, late on init, when nobody else has registered one.
define( 'ABSPATH', '/' );
$GLOBALS['__init'] = array(); $GLOBALS['shortcode_tags'] = array();
function add_action( $hook, $cb, $priority = 10 ) { if ( 'init' === $hook ) { $GLOBALS['__init'][] = array( $priority, $cb ); } }
function add_shortcode( $tag, $cb ) { $GLOBALS['shortcode_tags'][ $tag ] = $cb; }
function shortcode_exists( $tag ) { return isset( $GLOBALS['shortcode_tags'][ $tag ] ); }
function __return_empty_string() { return ''; }
require $root . '/inc/setup.php';
$init = static function () { foreach ( $GLOBALS['__init'] as $h ) { $h[1](); } };
$init();
ok( isset( $GLOBALS['shortcode_tags']['sn_reading_path'] ) && '' === $GLOBALS['shortcode_tags']['sn_reading_path'](), 'without the plugin [sn_reading_path] prints nothing' );
ok( array() !== $GLOBALS['__init'] && min( array_column( $GLOBALS['__init'], 0 ) ) > 10, 'and it is registered after the default init priority' );
$GLOBALS['shortcode_tags']['sn_reading_path'] = 'plugins_own';
$init();
ok( 'plugins_own' === $GLOBALS['shortcode_tags']['sn_reading_path'], 'a registered [sn_reading_path] is left as it is' );

// The shortcodes stay registered for post content (owner decision 2026-09-12,
// inc/blocks-php-only.php); removing a bridge never removed its shortcode.
$setup = (string) file_get_contents( $root . '/inc/setup.php' );
ok( false !== strpos( $setup, "add_shortcode( 'current_year', 'signal_noise_current_year' );" ), '[current_year] stays registered in inc/setup.php' );
ok( ! preg_match( "/add_filter\(\s*'render_block'/", $setup ), 'inc/setup.php no longer carries a render_block filter' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
