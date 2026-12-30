<?php
/**
 * The line under the title of a page that AI translated (inc/pages-es.php):
 * which pages have it, where it stands, and the second line of the privacy page.
 *
 * Run: php tests/pages-es-line.php
 */
if ( PHP_SAPI !== 'cli' && ! defined( 'WP_CLI' ) ) { http_response_code( 404 ); exit; }

define( 'SN_PILLAR_EYEBROW_TEST', true );
require __DIR__ . '/lib/notes-page.php';
require __DIR__ . '/lib/notes-es-plugin.php';
$root = dirname( __DIR__ );
foreach ( array( 'lang-toggle', 'notes-es', 'pillar-title-eyebrow', 'pages-es' ) as $module ) {
	require "$root/inc/$module.php";
}
function sn_lang_page_kind( int $id ): string { return $GLOBALS['snp']['kinds'][ $id ] ?? ''; }
function get_page_uri( $p ) { $p = get_post( $p ); return $p->path ?? $p->post_name; }
function is_admin() { return false; }
function is_feed() { return $GLOBALS['snp']['feed'] ?? false; }
function get_the_ID() { return get_queried_object_id(); }

$pass = 0; $fail = 0;
function ok( $c, $m ) { global $pass, $fail; if ( $c ) { ++$pass; echo "PASS: $m\n"; } else { ++$fail; echo "FAIL: $m\n"; } }

/** Draw one block as WordPress does: through its own filter, with the arguments that filter asked for. */
function block( $name, $html ) {
	$hook   = 'render_block_' . $name;
	$filter = $GLOBALS['snp_filters'][ $hook ] ?? null;
	return $filter ? $filter( ...array_slice( array( $html, array( 'blockName' => $name ), null ), 0, $GLOBALS['snp_filter_calls'][ $hook ][1] ) ) : $html;
}
/** Draw one page as a template does: the title block, if it has one, then the text. */
function draw( $kind, $en_path, $body, $title_block, $post = 960 ) {
	snp_spanish_site();
	snp_add(
		snp_post( 910, 'English', '2026-01-01 00:00:00', array( 'post_type' => 'page', 'path' => $en_path ) ),
		snp_post( 960, 'Español', '2026-01-01 00:00:00', array( 'post_type' => 'page', 'path' => 'es-page', 'post_content' => $body ) )
	);
	$GLOBALS['snp']['pairs'][960] = 910;
	$GLOBALS['snp']['kinds']      = array( 960 => $kind, 910 => $kind );
	$GLOBALS['snp']['queried']    = $post;
	unset( $GLOBALS['sn_pages_es_line_done'] );
	$out = $title_block ? block( 'core/post-title', '<h1 class="wp-block-post-title">Español</h1>' ) : '';
	return $out . block( 'core/post-content', '<div class="entry-content">' . $body . '</div>' );
}
$link = static fn( $path, $words ) => '<a href="https://x.test/' . $path . '/" hreflang="en">' . $words . '</a>';
$line = static fn( $path ) => '<p class="sn-note-translated has-rust-color has-text-color has-body-font-family has-small-font-size">Traducida con IA del ' . $link( $path, 'original en inglés' ) . '.</p>';

echo "Group: where it stands\n";
foreach ( array( 'title', 'content' ) as $part ) {
	ok( array( 'sn_pages_es_line_filter', array( 11, 3 ) ) === array( $GLOBALS['snp_filters'][ "render_block_core/post-$part" ] ?? '', $GLOBALS['snp_filter_calls'][ "render_block_core/post-$part" ] ?? array() ), "it is drawn with the $part block, after the series number of a paper" );
}
ok( '<h1 class="wp-block-post-title">Español</h1>' . $line( 'call' ) . '<div class="entry-content"><p>Texto.</p></div>' === draw( 'translated', 'call', '<p>Texto.</p>', true ), 'under the title that the template prints' );
$body = '<header><p>Ahora</p><h1 class="sn-now-headline">Ahora.</h1><p>Entrada.</p></header><h1>Otro</h1>';
ok( '<div class="entry-content"><header><p>Ahora</p><h1 class="sn-now-headline">Ahora.</h1>' . $line( 'now' ) . '<p>Entrada.</p></header><h1>Otro</h1></div>' === draw( 'translated', 'now', $body, false ), 'after the first title of the text, when the title is there' );
ok( str_starts_with( draw( 'translated', 'now', $body, true ), '<h1 class="wp-block-post-title">Español</h1><div' ) && 1 === substr_count( draw( 'translated', 'now', $body, true ), 'Traducida con IA' ), 'once, also when the template prints a title too' );
draw( 'translated', 'now', $body, false );
ok( '<p class="sn-note-translated' === substr( block( 'core/post-content', '<div>Texto.</div>' ), 0, 28 ), 'over the text, when its title is not shown today' );
draw( 'translated', 'now', '[a_page]', false );
unset( $GLOBALS['sn_pages_es_line_done'] );
ok( '<div><h1>Uno</h1>' . $line( 'now' ) . '<p>Dos</p></div>' === block( 'core/post-content', '<div><h1>Uno</h1><p>Dos</p></div>' ), 'after a title that neither the template nor the stored text has' );

ok( 1 === preg_match( '/\.sn-provenance \.sn-note-translated \{\s*margin-block-end: var\(--wp--preset--spacing--30\);/', (string) file_get_contents( "$root/assets/css/components-05-provenance-pillar.css" ) ), 'on a paper it keeps its space above the summary' );

echo "\nGroup: which pages\n";
foreach ( array( 'coded', 'written', '' ) as $kind ) {
	ok( ! str_contains( draw( $kind, 'stats', '<p>Texto.</p>', true ), 'Traducida' ), 'none on a page of kind "' . $kind . '"' );
}
ok( ! str_contains( draw( 'translated', 'call', '<p>Text.</p>', true, 910 ), 'Traducida' ), 'none on the English page' );
draw( 'translated', 'call', '<p>Texto.</p>', true );
ok( '<p>x</p>' === sn_pages_es_line_filter( '<p>x</p>', array( 'blockName' => 'core/paragraph' ) ), 'no other block gets it' );
$GLOBALS['snp']['feed'] = true;
ok( '<h1>x</h1>' === block( 'core/post-title', '<h1>x</h1>' ), 'nor a feed' );
ok( str_contains( sn_note_translated_html( 103 ), 'https://x.test/notes/n-3/' ), 'a note keeps its own' );

echo "\nGroup: the privacy page\n";
$privacy = draw( 'translated', 'privacy-policy', '<p>Texto.</p>', true );
ok( str_contains( $privacy, $line( 'privacy-policy' ) . '<p class="sn-note-translated has-rust-color has-text-color has-body-font-family has-small-font-size">Esta es una traducción. Ante cualquier diferencia, vale el ' . $link( 'privacy-policy', 'texto en inglés' ) . '.</p><div' ), 'a second line says which text counts, with a link to it' );
ok( ! str_contains( draw( 'translated', 'accessibility', '<p>Texto.</p>', true ), 'Esta es una traducción' ), 'no other page has it' );

echo "\nGroup: without the companion plugin\n";
$code = 'define("ABSPATH","/"); define("SN_PILLAR_EYEBROW_TEST",true); function add_filter(){} function is_admin(){return false;} function is_feed(){return false;} function is_singular(){return true;} function get_queried_object_id(){return 960;} function get_the_ID(){return 960;} function get_post_field(){return "";} foreach(array("notes-es","pillar-title-eyebrow","pages-es") as $m){require ' . var_export( "$root/inc/", true ) . '.$m.".php";} echo sn_pages_es_line_filter("<h1>x</h1>",array("blockName"=>"core/post-title"));';
ok( '<h1>x</h1>' === trim( (string) shell_exec( 'php -r ' . escapeshellarg( $code ) ) ), 'the page as it is' );

echo "\nResult: $pass passed, $fail failed.\n";
exit( $fail > 0 ? 1 : 0 );
