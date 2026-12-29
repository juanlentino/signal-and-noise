<?php
/**
 * /notes/ in English, printed by the renderer that also prints the Spanish list
 * (tests/notes-es-list.php): its words, with Spanish notes on the site.
 *
 * Run: php tests/notes-en-beside-es.php
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }

require __DIR__ . '/lib/notes-page.php';
require __DIR__ . '/lib/notes-es-plugin.php';
$root = dirname( __DIR__ );
foreach ( array( 'notes-index-helpers', 'notes-index-row', 'blocks-view-transitions', 'lang-toggle', 'notes-es' ) as $module ) {
	require "$root/inc/$module.php";
}
function sn_theme_t( $en, $es ) { return sn_theme_is_spanish() ? $es : $en; }

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { ++$pass; echo "PASS: $m\n"; } else { ++$fail; echo "FAIL: $m\n"; } }

snp_spanish_site();
$GLOBALS['snp']['queried'] = 900;
$_SERVER['REQUEST_URI']    = '/notes/';
$_GET['buscar']            = 'cancion';
$en = snp_render( $root );
foreach ( array( '>Notes.</h1>', '>Notes: Index</p>', 'Last updated 2026.12.28', 'First time? Start here', 'All tags', 'name="s"', '>Third note</a>', '>04 min<', '>v3</span>', '<main class="sn-notes-page" id=' ) as $string ) {
	ok( str_contains( $en, $string ), "/notes/ prints \"$string\"" );
}
foreach ( array( 'canción', 'Notas', 'Música con IA', 'buscar', 'hreflang' ) as $string ) { ok( ! str_contains( $en, $string ), "/notes/ prints no \"$string\"" ); }

$english = array(
	''     => array( 'Index &middot; 2026', 'Working notes on music, AI, and the infrastructure underneath.', 'Every note lands in whatever reader you already use, the day it goes up:', 'Nothing is sent to me, and nothing about you is collected:', '<label class="screen-reader-text" for="sn-notes-q">Search notes</label>', 'placeholder="Search notes"', 'aria-label="Search"' ),
	'note' => array( 'Notes: Search &middot; &ldquo;note&rdquo;', '>Clear &times;</a>', '>4 notes found</p>' ),
	'thir' => array( '>1 note found</p>' ),
	'zzz'  => array( 'Nothing matches &ldquo;zzz&rdquo;. Notes, essays, and pages all searched.' ),
);
foreach ( $english as $term => $strings ) {
	$_GET = array_filter( array( 's' => $term ) );
	$en   = snp_render( $root );
	foreach ( $strings as $string ) { ok( str_contains( $en, $string ), "/notes/ says \"$string\"" . ( $term ? " for \"$term\"" : '' ) ); }
}
$_GET = array();
$GLOBALS['snp']['posts'] = array_filter( $GLOBALS['snp']['posts'], static fn( $p ) => 'post' !== $p->post_type );
ok( str_contains( snp_render( $root ), 'No notes published yet. Check back soon.' ), '/notes/ says so when there are no notes' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
