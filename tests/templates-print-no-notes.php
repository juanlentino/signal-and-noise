<?php
/**
 * Test: pages do not carry developer notes.
 *
 * WordPress prints the HTML comments of a template file into every page, and
 * the file of a small block sheet as it is. Notes on the templates live in
 * docs/TEMPLATES.md; block sheets are shortened after core inlined them.
 */

if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}

$pass = 0;
$fail = 0;
function ok( $cond, $label ) {
	global $pass, $fail;
	$cond ? $pass++ : $fail++;
	echo ( $cond ? 'PASS: ' : 'FAIL: ' ) . $label . "\n";
}

/** HTML comments that are not block delimiters, in what a template file prints. */
function notes_in( $text ) {
	$printed = preg_replace( '/<\?php.*?(\?>|\z)/s', '', $text );
	preg_match_all( '/<!--(?!\s*\/?wp:).*?-->/s', $printed, $m );
	return $m[0];
}
ok( 1 === count( notes_in( "<?php /* <!-- code --> */ ?>\n<!-- wp:group -->\n<!-- a\nnote -->\n<!-- /wp:group -->" ) ), 'the search finds a note, not a block and not PHP' );

$root  = dirname( __DIR__ );
$files = array_merge( glob( "$root/templates/*.html" ), glob( "$root/parts/*.html" ), glob( "$root/patterns/*.php" ) );
ok( count( $files ) >= 20, count( $files ) . ' template files read (floor 20)' );
foreach ( $files as $file ) {
	$notes = notes_in( file_get_contents( $file ) );
	if ( $notes ) {
		ok( false, substr( $file, strlen( $root ) + 1 ) . ' prints a note, move it to docs/TEMPLATES.md: ' . substr( preg_replace( '/\s+/', ' ', $notes[0] ), 0, 60 ) );
	}
}
ok( 0 === $fail, 'no template file prints a note' );

// Block sheets, as core leaves them in the queue after wp_maybe_inline_styles().
define( 'ABSPATH', '/' );
set_error_handler( static function ( $level, $message ) { ok( false, "PHP says: $message" ); return true; } );
$GLOBALS['hooks'] = array();
function add_action( $hook, $cb, $priority = 10 ) { $GLOBALS['hooks'][ $hook ][] = array( $cb, $priority ); }
function get_theme_file_uri( $path = '' ) { return 'https://example.test/wp-content/themes/signal-and-noise' . ( $path ? "/$path" : '' ); }
function wp_styles() { return $GLOBALS['queue']; }
require "$root/inc/asset-combine.php";
require "$root/inc/block-styles-enqueue.php";
$sheet = static fn( $src, $after, $inlined = null ) => (object) array( 'src' => $src, 'extra' => array_filter( array( 'after' => $after, 'inlined_src' => $inlined ) ) );
$css   = "/* a note */\n.a {\n\tcolor: red;\n}\n";
$GLOBALS['queue'] = (object) array( 'registered' => array(
	'ours'   => $sheet( false, array( $css ), get_theme_file_uri( 'blocks/term/style.css' ) ),
	'core'   => $sheet( false, array( $css ), 'https://example.test/wp-includes/blocks/group/style.min.css' ),
	'inline' => $sheet( false, array( $css ) ),
	'linked' => $sheet( 'https://example.test/x.css', array() ),
) );
foreach ( array( 'wp_head', 'wp_footer' ) as $hook ) {
	$later = array_filter( $GLOBALS['hooks'][ $hook ] ?? array(), static fn( $h ) => 'sn_shorten_inlined_block_styles' === $h[0] && $h[1] > 1 && $h[1] < 8 );
	ok( 1 === count( $later ), "$hook: after core inlined the sheets (priority 1) and before it prints them" );
}
sn_shorten_inlined_block_styles();
sn_shorten_inlined_block_styles(); // Both hooks run on a page.
$after = array_map( static fn( $s ) => $s->extra['after'][0] ?? '', $GLOBALS['queue']->registered );
ok( '.a{color: red}' === $after['ours'], 'a block sheet of the theme is printed without its notes' );
ok( $css === $after['core'] && $css === $after['inline'], 'the styles of others stay as they are' );

// The shortening does not know what stands in quotes, so no sheet may hold there what it changes.
$changed = static function ( $css ) {
	preg_match_all( '~"[^"\n]*"|\'[^\'\n]*\'|/\*.*?\*/~s', $css, $m );
	return array_filter( $m[0], static fn( $q ) => '/' !== $q[0] && preg_match( '~\s{2}|[{};]|/\*~', $q ) );
};
ok( 2 === count( $changed( '/* "a  b" */ .a::before { content: "a; b" } .b::before { content: "/* c */" } .c::before { content: "d" }' ) ), 'the search finds quoted text with a semicolon and with a comment, not a quote inside a note' );
foreach ( array_merge( glob( "$root/blocks/*/style.css" ), glob( "$root/assets/css/blocks/*.css" ) ) as $file ) {
	ok( array() === $changed( file_get_contents( $file ) ), substr( $file, strlen( $root ) + 1 ) . ': no quoted text that shortening would change' );
}

echo "\n--- $pass passed, $fail failed ---\n";
exit( $fail > 0 ? 1 : 0 );
