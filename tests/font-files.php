<?php
/**
 * Every font file the theme ships is one it registers, and every one it
 * registers ships. The lists of fonts are in theme.json and in the looks (styles/).
 *
 * WHY (2026.10, theme audit P3-3): four latin-ext .woff2 files rode every
 * release zip for months with nothing referencing them: no theme.json
 * fontFace, no CSS, no PHP. A file nothing loads is weight with no reader.
 *
 * Run: php tests/font-files.php
 */

if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) {
	http_response_code( 404 );
	exit;
}

$pass = 0;
$fail = 0;
function ok( $c, $m ) {
	global $pass, $fail;
	if ( $c ) { ++$pass; echo "PASS: $m\n"; } else { ++$fail; echo "FAIL: $m\n"; }
}

$root  = dirname( __DIR__ );
$registered = array();
foreach ( array_merge( array( $root . '/theme.json' ), glob( $root . '/styles/*.json' ) ) as $file ) {
	foreach ( json_decode( (string) file_get_contents( $file ), true )['settings']['typography']['fontFamilies'] ?? array() as $family ) {
		foreach ( $family['fontFace'] ?? array() as $face ) {
			foreach ( (array) ( $face['src'] ?? array() ) as $src ) {
				$registered[ $src ] = basename( str_replace( 'file:./', '', $src ) );
			}
		}
	}
}
ok( count( $registered ) > 0, 'theme.json and the looks register font faces (' . count( $registered ) . ')' );

$shipped = array_map( 'basename', glob( $root . '/assets/fonts/*.{woff,woff2}', GLOB_BRACE ) );
foreach ( $shipped as $file ) {
	ok( in_array( $file, $registered, true ), "assets/fonts/$file is registered in theme.json or in a look (one that no list of fonts names can go)" );
}
foreach ( $registered as $file ) {
	ok( in_array( $file, $shipped, true ), "registered font $file exists in assets/fonts/" );
}

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
