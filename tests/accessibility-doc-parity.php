<?php
/**
 * Tests: the contrast tables of docs/ACCESSIBILITY.md are the ones that the
 * design files give.
 *
 * Each table is written here from theme.json and styles/*.json and has to stand
 * in the document word for word. If one does not, the test prints it, ready to
 * paste over the old one.
 *
 * WHAT IT CANNOT SEE: whether a pairing is REACHED by a reader. That is a fact
 * about CSS and HTML, and the document's "which of these actually occur"
 * section is prose.
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { ++$pass; echo "PASS: $m\n"; } else { ++$fail; echo "FAIL: $m\n"; } }
echo "docs/ACCESSIBILITY.md agrees with the palettes\n\n";

$root = realpath( __DIR__ . '/..' );

function adp_lum( $hex ) {
	$hex = ltrim( strtolower( trim( $hex ) ), '#' );
	if ( 3 === strlen( $hex ) ) { $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2]; }
	$c = array();
	foreach ( array( 0, 2, 4 ) as $i ) {
		$v = hexdec( substr( $hex, $i, 2 ) ) / 255;
		$c[] = ( $v <= 0.03928 ) ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
	}
	return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
}
function adp_ratio( $a, $b ) {
	$x = adp_lum( $a ); $y = adp_lum( $b );
	return ( max( $x, $y ) + 0.05 ) / ( min( $x, $y ) + 0.05 );
}
/** The verdict rule the doc uses, in one place so the doc and the test cannot disagree about it. */
function adp_verdict( $r ) {
	if ( $r >= 4.5 ) { return 'PASS'; }
	return $r >= 3.0 ? 'large-only' : 'FAIL';
}

require_once __DIR__ . '/lib/custom-colors.php';

/** The rows of a table: the ink, then the ground. */
const ROWS = array( 'bone void', 'bone asphalt', 'rust void', 'rust asphalt', 'blood void', 'blood asphalt', 'signal void', 'signal asphalt', 'void blood', 'bone blood' );
/** The table of one palette, as the document has it. */
function adp_table( $name, array $colors ) {
	$out = "| palette | foreground | background | resolved | ratio | verdict |\n|---|---|---|---|---|---|\n";
	foreach ( ROWS as $row ) {
		list( $ink, $ground ) = explode( ' ', $row );
		$ratio = adp_ratio( $colors[ $ink ], $colors[ $ground ] );
		$out  .= sprintf( "| `%s` | `%s` | `%s` | `%s` on `%s` | **%.2f : 1** | %s |\n", $name, $ink, $ground, $colors[ $ink ], $colors[ $ground ], $ratio, adp_verdict( $ratio ) );
	}
	return $out;
}

// One table for the light side of each look, and one for each dark set: the looks that set none share theme.json's.
$tables = array();
$shared = array_slice( sn_looks()['root dark']['colors'], 0, 7 );
foreach ( sn_looks() as $label => $look ) {
	$own  = array_slice( $look['colors'], 0, 7 ) !== $shared;
	$name = $look['dark'] ? ( $own ? $label : 'dark' ) : substr( $label, 0, -strlen( ' light' ) );
	$tables[ $name ] = adp_table( $name, $look['colors'] );
}
ok( isset( $tables['root'], $tables['dark'] ) && count( $tables ) >= 3, 'the looks load from the design files: ' . implode( ', ', array_keys( $tables ) ) );
ok( str_replace( '`root`', '`dark`', $tables['root'] ) !== $tables['dark'], 'the dark table has colors of its own' );

$doc = (string) file_get_contents( $root . '/docs/ACCESSIBILITY.md' );
foreach ( $tables as $name => $table ) {
	$there = str_contains( $doc, $table );
	ok( $there, "the document has the table of `$name`" );
	if ( ! $there ) { echo "\nPaste this table into docs/ACCESSIBILITY.md, over the one of `$name` if there is one:\n\n$table\n"; }
}
ok( count( $tables ) * count( ROWS ) === preg_match_all( '/^\| `[^`|]+` \| `[a-z]+` \| `[a-z]+` \| `#/m', $doc ), 'and no row of another palette' );

// ── the doc must not misname what enforces it ──────────────────────────────
echo "\nGroup: the enforcement list names files that exist\n";
$named = array();
if ( preg_match_all( '#`(tests/[a-z0-9-]+\.php)`#', $doc, $t ) ) { $named = array_unique( $t[1] ); }
ok( count( $named ) >= 5, 'the doc names at least 5 enforcing suites (' . count( $named ) . ')' );
$missing = array_filter( $named, function ( $f ) use ( $root ) { return ! is_file( $root . '/' . $f ); } );
foreach ( $missing as $f ) { echo "  -> named but absent: $f\n"; }
ok( empty( $missing ), 'every suite the doc names exists (' . count( $missing ) . ' missing)' );
ok( in_array( 'tests/accessibility-doc-parity.php', $named, true ), 'the doc names THIS file as what keeps it honest' );

// ── negative controls ──────────────────────────────────────────────────────
echo "\nGroup: negative controls\n";
ok( abs( adp_ratio( '#000000', '#ffffff' ) - 21.0 ) < 0.01, 'the maths agrees with the spec boundary: 21:1' );
ok( 'PASS' === adp_verdict( 4.5 ) && 'large-only' === adp_verdict( 3.0 ) && 'FAIL' === adp_verdict( 2.99 ), 'the verdict rule sits exactly on the AA and large-text boundaries' );
$wrong = preg_replace( '/\*\*[\d.]+ : 1\*\*/', '**99.00 : 1**', $tables['root'], 1 );
ok( ! str_contains( str_replace( $tables['root'], $wrong, $doc ), $tables['root'] ), 'a changed ratio in the document is found' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
