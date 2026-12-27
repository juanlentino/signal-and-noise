<?php
/**
 * Every font file the theme ships has a reader, and every file a list of fonts
 * names is there. The lists of fonts are in theme.json and in the looks (styles/).
 *
 * A font that every computer has needs no file. Its row has no fontFace, and this
 * test names the row in a note, because it cannot see how the font looks.
 *
 * The plugin's page /verify/ loads four of the files by their address, so they stay
 * in assets/fonts/ when the theme takes other fonts.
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

/** The files that the plugin's page /verify/ loads (inc/provenance-verify.php there), and their font. */
const READ_BY_PLUGIN = array(
	'bebas-neue-latin.woff2'  => 'Bebas Neue',
	'dm-mono-300-latin.woff2' => 'DM Mono',
	'dm-mono-400-latin.woff2' => 'DM Mono',
	'dm-mono-500-latin.woff2' => 'DM Mono',
);

$root       = dirname( __DIR__ );
$registered = array();
$rows       = 0;
foreach ( array_merge( array( $root . '/theme.json' ), glob( $root . '/styles/*.json' ) ) as $file ) {
	foreach ( json_decode( (string) file_get_contents( $file ), true )['settings']['typography']['fontFamilies'] ?? array() as $family ) {
		++$rows;
		$row  = basename( $file ) . ', font "' . $family['slug'] . '"';
		$font = trim( (string) strtok( $family['fontFamily'], ',' ), " '\"" );
		if ( empty( $family['fontFace'] ) ) {
			ok( ! in_array( $font, READ_BY_PLUGIN, true ), "$row: $font comes without a file" . ( in_array( $font, READ_BY_PLUGIN, true ) ? '. Its files are in assets/fonts/: name them in the fontFace of the row' : '' ) );
			echo "NOTE: $row: a computer that does not have $font shows the next font of the row.\n";
		}
		foreach ( $family['fontFace'] ?? array() as $face ) {
			foreach ( (array) ( $face['src'] ?? array() ) as $src ) {
				$registered[ $src ] = basename( str_replace( 'file:./', '', $src ) );
			}
		}
	}
}
ok( $rows > 1, "the lists of fonts are read ($rows rows)" );

$shipped = array_map( 'basename', glob( $root . '/assets/fonts/*.{woff,woff2}', GLOB_BRACE ) );
foreach ( $shipped as $file ) {
	$read = in_array( $file, $registered, true ) || isset( READ_BY_PLUGIN[ $file ] );
	ok( $read, "assets/fonts/$file has a reader" . ( $read ? '' : ': no list of fonts names it and the plugin does not load it. Take the file out, or name it in a fontFace' ) );
}
foreach ( $registered as $file ) {
	$has = in_array( $file, $shipped, true );
	ok( $has, "a fontFace names $file, " . ( $has ? 'and it is in assets/fonts/' : 'but assets/fonts/ does not have it. Put the file there, or change the src' ) );
}
foreach ( array_keys( READ_BY_PLUGIN ) as $file ) {
	$has = in_array( $file, $shipped, true );
	ok( $has, "assets/fonts/$file is there for the plugin's page /verify/" . ( $has ? '' : ', which loads it by its address. Put the file back' ) );
}

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
