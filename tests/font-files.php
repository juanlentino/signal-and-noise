<?php
/**
 * Every font file the theme ships has a reader, and every file a list of fonts
 * names is there. The lists of fonts are in theme.json and in the looks (styles/).
 *
 * A font that every computer has needs no file. Its row has no fontFace, and this
 * test names the row in a note, because it cannot see how the font looks.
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

$root       = dirname( __DIR__ );
$registered = array();
$rows       = 0;
foreach ( array_merge( array( $root . '/theme.json' ), glob( $root . '/styles/*.json' ) ) as $file ) {
	foreach ( json_decode( (string) file_get_contents( $file ), true )['settings']['typography']['fontFamilies'] ?? array() as $family ) {
		++$rows;
		$row  = basename( $file ) . ', font "' . $family['slug'] . '"';
		$font = trim( (string) strtok( $family['fontFamily'], ',' ), " '\"" );
		if ( empty( $family['fontFace'] ) ) {
			$there = glob( $root . '/assets/fonts/' . strtolower( str_replace( ' ', '-', $font ) ) . '-*' );
			ok( ! $there, "$row: $font comes without a file" . ( $there ? '. Its files are in assets/fonts/: name them in the fontFace of the row' : '' ) );
			echo "NOTE: $row: a computer that does not have $font shows the next font of the row.\n";
		}
		foreach ( $family['fontFace'] ?? array() as $face ) {
			foreach ( (array) ( $face['src'] ?? array() ) as $src ) {
				$registered[ $src ] = str_replace( 'file:./', '', $src );
			}
		}
	}
}
ok( $rows > 1, "the lists of fonts are read ($rows rows)" );

$cards = (string) file_get_contents( $root . '/inc/og-fonts.php' ); // The fonts of the share cards.
foreach ( glob( $root . '/assets/fonts/{,*/,*/*/}*.{woff,woff2,ttf,otf}', GLOB_BRACE ) as $file ) {
	$file = substr( $file, strlen( $root ) + 1 );
	$read = in_array( $file, $registered, true ) || str_contains( $cards, "'$file'" );
	ok( $read, "$file has a reader" . ( $read ? '' : ': no list of fonts names it, and inc/og-fonts.php does not load it. Take the file out, or name it in a fontFace' ) );
}
foreach ( $registered as $file ) {
	$has = is_file( "$root/$file" );
	ok( $has, "a fontFace names $file, " . ( $has ? 'and it is there' : 'but the theme folder does not have it. Put the file there, or change the src' ) );
}

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
