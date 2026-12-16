<?php
/**
 * Tests: the skip link reads in Spanish on Spanish pages (inc/lang-skip-link.php).
 *
 * Core prints "Skip to content" before every block template, and the theme
 * prints the same string on the three pages that render whole from PHP
 * (inc/frontend-filters.php). Core runs as en_US on every request, so a
 * Spanish page, marked lang="es-AR", carried that one English string, read
 * out by a screen reader in a Spanish voice. Owner, 2026-12-17: on Spanish
 * pages it reads "Saltar al contenido". English pages are untouched.
 *
 * Run: php tests/lang-skip-link.php
 */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', '/' ); }

$pass = 0; $fail = 0;
function ok( $cond, $label ) {
	global $pass, $fail;
	if ( $cond ) { $pass++; echo "PASS: $label\n"; } else { $fail++; echo "FAIL: $label\n"; }
}
$GLOBALS['__filters'] = array();
function add_filter( $hook, $cb, $prio = 10, $args = 1 ) { $GLOBALS['__filters'][] = array( $hook, $cb, $prio, $args ); }
$GLOBALS['__lang'] = 'en';
function sn_theme_is_spanish() { return 'es' === $GLOBALS['__lang']; }

$file = __DIR__ . '/../inc/lang-skip-link.php';
ok( is_file( $file ), 'inc/lang-skip-link.php exists' );
if ( ! is_file( $file ) ) { echo "\nResult: $pass passed, " . ( $fail ) . " failed.\n"; exit( 1 ); }
require $file;

echo "Group: the string\n";
$GLOBALS['__lang'] = 'es';
ok( 'Saltar al contenido' === sn_lang_skip_link_text( 'Skip to content', 'Skip to content' ), 'a Spanish page: Saltar al contenido' );
ok( 'Search' === sn_lang_skip_link_text( 'Search', 'Search' ), 'a Spanish page: every other core string is returned as it came' );
ok( 'Saltar al contenido' === sn_lang_skip_link_text( 'Ir al contenido', 'Skip to content' ), 'the owner\'s wording wins over a language pack\'s' );
$GLOBALS['__lang'] = 'en';
ok( 'Skip to content' === sn_lang_skip_link_text( 'Skip to content', 'Skip to content' ), 'an English page: untouched' );

echo "Group: the wiring\n";
$hit = array_values( array_filter( $GLOBALS['__filters'], static fn( $f ) => 'sn_lang_skip_link_text' === $f[1] ) );
ok( 1 === count( $hit ) && 'gettext_default' === $hit[0][0] && 2 === $hit[0][3], 'one filter, on core\'s default text domain only, taking the translation and the source' );

echo "Group: both skip links use the string this keys on\n";
$theme = (string) file_get_contents( __DIR__ . '/../inc/frontend-filters.php' );
ok( false !== strpos( $theme, "esc_html__( 'Skip to content' )" ), 'the theme\'s own skip link asks core for the same string, in the default domain' );
ok( false !== strpos( (string) file_get_contents( __DIR__ . '/../inc/lang-chrome.php' ), "lang-skip-link.php" ), 'the file is loaded with the rest of the Spanish chrome' );
$core = getenv( 'SNT_WP_CORE_INCLUDES' ) ? rtrim( (string) getenv( 'SNT_WP_CORE_INCLUDES' ), '/' ) . '/block-template.php' : '';
if ( '' !== $core && is_file( $core ) ) {
	ok( false !== strpos( (string) file_get_contents( $core ), "'Skip to content'" ), 'core\'s block template skip link still uses the string (read from the core under test)' );
} else {
	echo "NOTE: core source not available (SNT_WP_CORE_INCLUDES unset); core's string was not checked.\n";
}

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail ? 1 : 0 );
