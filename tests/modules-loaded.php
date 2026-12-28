<?php
/**
 * Every file in inc/ is loaded. The modules call each other without asking
 * whether the other one is there, so a load line that goes missing stops the
 * page.
 *
 * Run: php tests/modules-loaded.php
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; echo "PASS: $m\n"; } else { $fail++; echo "FAIL: $m\n"; } }

/** The .php paths that a file names in its code. A comment does not count. */
function php_paths( $code ) {
	$paths = array();
	foreach ( PhpToken::tokenize( $code ) as $token ) {
		$text = trim( $token->text, '\'"' );
		if ( $token->is( T_CONSTANT_ENCAPSED_STRING ) && str_ends_with( $text, '.php' ) ) {
			$paths[] = $text;
		}
	}
	return $paths;
}
ok( array( 'b.php' ) === php_paths( "<?php // require 'a.php';\nrequire 'b.php';" ), 'control: a load line in a comment does not count' );

$root    = dirname( __DIR__ );
$files   = glob( "$root/inc/*.php" );
$loaded  = php_paths( (string) file_get_contents( "$root/functions.php" ) );
$missing = array_filter( $loaded, static fn( $path ) => ! is_file( $root . $path ) );
ok( count( $loaded ) > 50 && array() === $missing, count( $loaded ) . ' files are named in functions.php and each one exists ' . implode( ', ', $missing ) );

$named = $loaded;
foreach ( $files as $file ) {
	$named = array_merge( $named, php_paths( (string) file_get_contents( $file ) ) );
}
// A module names a neighbor by its file name alone. A name that is a template's (404-es.php) is that template.
$gone = array_filter( $named, static fn( $path ) => ! is_file( "$root/templates/" . basename( $path, '.php' ) . '.html' ) && ! str_contains( ltrim( $path, '/' ), '/' ) && ! is_file( "$root/inc/" . ltrim( $path, '/' ) ) );
ok( array() === $gone, 'each neighbor that a module names exists ' . implode( ', ', $gone ) );
$orphans = array_diff( array_map( 'basename', $files ), array_map( 'basename', $named ) );
ok( array() === $orphans, 'functions.php or another module loads each of the ' . count( $files ) . ' files in inc/ ' . implode( ', ', $orphans ) );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
